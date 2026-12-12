<?php

declare(strict_types=1);

namespace Modules\Seller\Subscription\Livewire;

use App\Actions\Subscription\AutoRenewAction;
use App\Actions\Subscription\RequestSubscriptionAction;
use App\Enums\RevenueModel;
use App\Enums\SubscriptionStatus;
use App\Exceptions\SubscriptionBlockedException;
use App\Models\Seller;
use App\Repositories\Contracts\SubscriptionRepositoryContract;
use App\Support\SubscriptionGate;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Seller\Shell\CurrentStore;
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
    use PaysOnline;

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
        $this->resetValidation();
        $this->paymentReference = '';
        $this->selectedPlanId = app(SubscriptionRepositoryContract::class)->findActivePlan($planId, $this->storeCategoryId(), false)?->id;
    }

    public function cancelChoice(): void
    {
        $this->selectedPlanId = null;
        $this->paymentReference = '';
        $this->resetValidation();
    }

    public function subscribe(): void
    {
        $plan = $this->selectedPlanId === null
            ? null
            : app(SubscriptionRepositoryContract::class)->findActivePlan($this->selectedPlanId, $this->storeCategoryId(), false);

        if ($plan === null) {
            $this->cancelChoice();
            session()->flash('error', 'That plan is no longer offered. Pick another one.');
            $this->redirectRoute('seller.subscription.index', navigate: true);

            return;
        }

        $online = ! $plan->isFree() && $this->onlinePayments();

        if (! $plan->isFree() && ! $online) {
            $this->validate(
                ['paymentReference' => ['required', 'string', 'min:6', 'max:100', 'regex:/^[A-Za-z0-9\-\/ ]+$/']],
                [
                    'paymentReference.required' => 'Enter the UPI or bank transaction reference (UTR) of your payment.',
                    'paymentReference.min' => 'A transaction reference is at least 6 characters long.',
                    'paymentReference.max' => 'Keep the transaction reference under 100 characters.',
                    'paymentReference.regex' => 'Use only letters, numbers, spaces, hyphens or slashes in the reference.',
                ],
            );
        }

        try {
            $subscription = app(RequestSubscriptionAction::class)->handle(
                $this->store(),
                $plan,
                ($plan->isFree() || $online) ? null : trim($this->paymentReference),
                auth()->user(),
            );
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
            $this->selectedPlanId = null;

            return;
        }

        session()->flash('success', $subscription->status === SubscriptionStatus::Active
            ? "You are on the {$subscription->plan_name} plan. Your drafts can now be published."
            : "Your {$subscription->plan_name} request was sent. ZooneOne will activate it once the payment is confirmed.");

        $this->redirectRoute('seller.subscription.index', navigate: true);
    }

    public function render(): View
    {
        $repo = app(SubscriptionRepositoryContract::class);
        $storeId = (int) $this->store()->id;

        return view('seller-subscription::plans', [
            'running' => $repo->runningFor($storeId),
            'pending' => $repo->pendingFor($storeId),
            // Point 71: a Commission-only store is offered no plans.
            'commissionOnly' => $this->store()->revenue_model === RevenueModel::CommissionOnly,
            'plans' => $this->store()->revenue_model === RevenueModel::CommissionOnly ? collect() : $repo->activePlans($this->storeCategoryId(), false),
            'history' => $repo->historyFor($storeId),
            'mayPublish' => app(SubscriptionGate::class)->allowsPublishing($storeId),
            'selectedPlan' => $this->selectedPlanId === null ? null : $repo->findActivePlan($this->selectedPlanId, $this->storeCategoryId(), false),
            'online' => $this->onlinePayments(),
        ])->layoutData([
            'pageTitle' => 'Subscription',
            'breadcrumbs' => [['label' => 'Account'], ['label' => 'Subscription']],
        ]);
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
