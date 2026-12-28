<?php

declare(strict_types=1);

namespace Modules\Seller\Subscription\Livewire;

use App\Actions\Subscription\AutoRenewAction;
use App\Actions\Subscription\RequestSubscriptionAction;
use App\Enums\RevenueModel;
use App\Enums\SubscriptionStatus;
use App\Exceptions\SubscriptionBlockedException;
use App\Exceptions\SubscriptionCouponRejectedException;
use App\Models\Seller;
use App\Models\SubscriptionPlan;
use App\Repositories\Contracts\SubscriptionRepositoryContract;
use App\Support\PublishInvitation;
use App\Support\StoreLaunchStatus;
use App\Support\SubscriptionGate;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Seller\Shell\Concerns\StaysOnItsStore;
use Modules\Seller\Shell\CurrentStore;
use Modules\Seller\Shell\StoreWords;
use Modules\Seller\Subscription\Livewire\Concerns\AppliesPlanCoupon;
use Modules\Seller\Subscription\Livewire\Concerns\PaysOnline;

/**
 * The store's subscription: the plan it is on, any request waiting on a
 * payment check, the plans ZooneOne offers, and its history.
 *
 * No {id} anywhere. The store is always CurrentStore, and the plan a seller
 * picks is re-read through findActivePlan(), so a hidden or retired plan id
 * posted from the browser is refused rather than sold.
 */
#[Layout('cuba.layouts.master')]
final class SubscriptionPlans extends Component
{
    use AppliesPlanCoupon;
    use PaysOnline;
    use StaysOnItsStore;

    public ?int $selectedPlanId = null;

    public string $paymentReference = '';

    public bool $autoRenewConsent = false;

    public function turnOnAutoRenew(): void
    {
        $running = app(SubscriptionRepositoryContract::class)->runningFor((int) $this->store()->id);

        if ($running === null) {
            return;
        }

        try {
            $link = app(AutoRenewAction::class)->enable($running, $this->autoRenewConsent, auth()->user());
        } catch (SubscriptionBlockedException $e) {
            $this->addError('autoRenewConsent', $e->getMessage());

            return;
        }

        if ($link !== null) {
            // Razorpay: the seller authorises the recurring mandate there.
            $this->redirect($link);

            return;
        }

        session()->flash('success', 'Automatic renewal is on. Your plan will renew when the current period ends.');
        $this->redirectRoute('seller.subscription.index', navigate: true);
    }

    public function turnOffAutoRenew(): void
    {
        $running = app(SubscriptionRepositoryContract::class)->runningFor((int) $this->store()->id);

        if ($running !== null) {
            try {
                app(AutoRenewAction::class)->disable($running, auth()->user());
                session()->flash('success', 'Automatic renewal is off. Your plan runs until the end of the current period.');
            } catch (SubscriptionBlockedException $e) {
                session()->flash('error', $e->getMessage());
            }
        }

        $this->redirectRoute('seller.subscription.index', navigate: true);
    }

    public function choose(int $planId): void
    {
        $this->cancelChoice();
        $this->selectedPlanId = $planId;
        $this->selectedPlanId = $this->chosenPlan()?->id;
    }

    public function cancelChoice(): void
    {
        $this->selectedPlanId = null;
        $this->paymentReference = '';
        $this->removeCoupon();
        $this->resetValidation();
    }

    public function subscribe(): void
    {
        $plan = $this->chosenPlan();

        if ($plan === null) {
            $this->cancelChoice();
            session()->flash('error', 'That plan is no longer offered. Pick another one.');
            $this->redirectRoute('seller.subscription.index', navigate: true);

            return;
        }

        $this->resetValidation();
        $coupon = $this->couponQuote($plan);

        if (! $this->couponIsSettled($coupon)) {
            return;
        }

        $nothingToPay = $plan->isFree() || $coupon?->total()->isZero() === true;
        $online = ! $nothingToPay && $this->onlinePayments();

        if (! $nothingToPay && ! $online) {
            $this->validateReference();
        }

        try {
            $subscription = app(RequestSubscriptionAction::class)->handle(
                $this->store(),
                $plan,
                ($nothingToPay || $online) ? null : trim($this->paymentReference),
                auth()->user(),
                $coupon,
            );
        } catch (SubscriptionCouponRejectedException $e) {
            $this->refuseCoupon($e->getMessage());

            return;
        } catch (SubscriptionBlockedException $e) {
            $this->addError('paymentReference', $e->getMessage());

            return;
        }

        if ($online) {
            try {
                $this->openCheckout($subscription);
            } catch (SubscriptionBlockedException $e) {
                session()->flash('error', $e->getMessage());
                $this->redirectRoute('seller.subscription.index', navigate: true);

                return;
            }

            // Checkout opens in the browser; the form closes behind it.
            $this->cancelChoice();

            return;
        }

        session()->flash('success', $subscription->status === SubscriptionStatus::Active
            ? "You are on the {$subscription->plan_name} plan.".$this->launchNote()
            : "Your {$subscription->plan_name} request was sent. ZooneOne will activate it once the payment is confirmed.");

        $this->redirectRoute('seller.subscription.index', navigate: true);
    }

    /** The store's next step, for the message of a plan that just started; nothing when PublishStorePopup opens and says it. */
    private function launchNote(): string
    {
        $store = $this->store();

        return app(PublishInvitation::class)->isDue($store) ? '' : ' '.app(StoreLaunchStatus::class)->message($store);
    }

    /** @throws ValidationException */
    private function validateReference(): void
    {
        try {
            $this->validate(
                ['paymentReference' => ['required', 'string', 'min:6', 'max:100', 'regex:/^[A-Za-z0-9\-\/ ]+$/']],
                [
                    'paymentReference.required' => 'Enter the UPI or bank transaction reference (UTR) of your payment.',
                    'paymentReference.min' => 'A transaction reference is at least 6 characters long.',
                    'paymentReference.max' => 'Keep the transaction reference under 100 characters.',
                    'paymentReference.regex' => 'Use only letters, numbers, spaces, hyphens or slashes in the reference.',
                ],
            );
        } catch (ValidationException $e) {
            $this->dispatch('crud-focus-invalid', field: 'paymentReference');

            throw $e;
        }
    }

    public function render(): View
    {
        $repo = app(SubscriptionRepositoryContract::class);
        $store = $this->store();
        $storeId = (int) $store->id;
        $selectedPlan = $this->chosenPlan();
        $coupon = $this->couponQuote($selectedPlan);
        $this->shownTotalPaise = $coupon?->total()->toPaise() ?? 0;

        return view('seller-subscription::plans', [
            'storeId' => $storeId,
            'running' => $running = $repo->runningFor($storeId),
            // The button stays until the store is published or waits for ZooneOne.
            'publishNext' => $running !== null && app(PublishInvitation::class)->stands($store),
            'pending' => $repo->pendingFor($storeId),
            // Point 71: a Commission-only store is offered no plans.
            'commissionOnly' => $this->store()->revenue_model === RevenueModel::CommissionOnly,
            'plans' => $this->store()->revenue_model === RevenueModel::CommissionOnly ? collect() : $repo->activePlans($this->storeCategoryId(), false),
            'history' => $repo->historyFor($storeId),
            'mayPublish' => app(SubscriptionGate::class)->allowsPublishing($storeId),
            'selectedPlan' => $selectedPlan,
            'coupon' => $coupon,
            'due' => $coupon?->total() ?? $selectedPlan?->price(),
            'online' => $this->onlinePayments(),
            'words' => StoreWords::for($this->store()),
        ])->layoutData([
            'pageTitle' => 'Subscription',
            'breadcrumbs' => [['label' => 'Account'], ['label' => 'Subscription']],
        ]);
    }

    /** The picked plan, read again each time: only one on offer to this store. */
    private function chosenPlan(): ?SubscriptionPlan
    {
        return $this->selectedPlanId === null
            ? null
            : app(SubscriptionRepositoryContract::class)->findActivePlan($this->selectedPlanId, $this->storeCategoryId(), false);
    }

    private function store(): Seller
    {
        return app(CurrentStore::class)->orFail();
    }

    private function storeCategoryId(): ?int
    {
        $id = $this->store()->category_id;

        return $id === null ? null : (int) $id;
    }
}
