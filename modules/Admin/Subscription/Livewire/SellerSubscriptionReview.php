<?php

declare(strict_types=1);

namespace Modules\Admin\Subscription\Livewire;

use App\Actions\Subscription\ActivateSubscriptionAction;
use App\Actions\Subscription\ManageStoreSubscriptionAction;
use App\Actions\Subscription\RejectSubscriptionAction;
use App\Exceptions\SubscriptionBlockedException;
use App\Models\SellerSubscription;
use App\Repositories\Contracts\SubscriptionRepositoryContract;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * One request, with the decision on it: confirm the payment and activate the
 * plan, or reject it with a note the seller reads.
 */
#[Layout('cuba.layouts.master')]
class SellerSubscriptionReview extends Component
{
    #[Locked]
    public int $subscriptionId;

    public bool $rejecting = false;

    public string $note = '';

    public function mount(int $id): void
    {
        abort_if(app(SubscriptionRepositoryContract::class)->find($id) === null, 404);

        $this->subscriptionId = $id;
    }

    public int $extendMonths = 1;

    public string $extendReference = '';

    public string $cancelReason = '';

    /** Requirement 6.7–6.8: extend an active subscription, with a manual payment record. */
    public function extend(): void
    {
        $this->validate(
            ['extendMonths' => ['required', 'integer', 'min:1', 'max:120'], 'extendReference' => ['nullable', 'string', 'max:100']],
            ['extendMonths.*' => 'Extend by 1 to 120 months.', 'extendReference.max' => 'Keep the reference under 100 characters.'],
        );

        $this->decide(fn (SellerSubscription $s) => app(ManageStoreSubscriptionAction::class)
            ->extend($s, $this->extendMonths, $this->extendReference, auth()->user()), 'extended');
    }

    /** Requirement 6.7: cancel, with a reason. */
    public function cancelSubscription(): void
    {
        $this->validate(
            ['cancelReason' => ['required', 'string', 'min:5', 'max:500']],
            ['cancelReason.required' => 'Enter the reason for cancelling.', 'cancelReason.min' => 'Give at least 5 characters.', 'cancelReason.max' => 'Keep the reason under 500 characters.'],
        );

        $this->decide(fn (SellerSubscription $s) => app(ManageStoreSubscriptionAction::class)
            ->cancel($s, $this->cancelReason, auth()->user()), 'cancelled');
    }

    public function activate(): void
    {
        $this->decide(fn (SellerSubscription $s) => app(ActivateSubscriptionAction::class)
            ->handle($s, auth()->user(), 'Payment confirmed.'), 'activated');
    }

    public function askReject(): void
    {
        $this->rejecting = true;
        $this->note = '';
        $this->resetValidation();
    }

    public function cancelReject(): void
    {
        $this->rejecting = false;
        $this->note = '';
        $this->resetValidation();
    }

    public function reject(): void
    {
        $this->validate(
            ['note' => ['required', 'string', 'min:10', 'max:1000']],
            [
                'note.required' => 'Enter the reason. The seller is shown exactly this.',
                'note.min' => 'Give at least 10 characters, so the seller knows what to fix.',
                'note.max' => 'Keep the reason under 1000 characters.',
            ],
        );

        $this->decide(fn (SellerSubscription $s) => app(RejectSubscriptionAction::class)
            ->handle($s, $this->note, auth()->user()), 'rejected');
    }

    public function render(): View
    {
        $subscription = $this->subscription();
        abort_if($subscription === null, 404);

        $repo = app(SubscriptionRepositoryContract::class);

        return view('admin::subscription.review', [
            'subscription' => $subscription,
            'running' => $repo->runningFor((int) $subscription->seller_id),
            'history' => $repo->historyFor((int) $subscription->seller_id, 10),
        ])->layoutData([
            'pageTitle' => 'Subscription request',
            'breadcrumbs' => [
                ['label' => 'Seller subscriptions', 'route' => 'admin.subscription.index'],
                ['label' => $subscription->seller->store_name],
            ],
        ]);
    }

    /** @param  callable(SellerSubscription): SellerSubscription  $decision */
    private function decide(callable $decision, string $outcome): void
    {
        $subscription = $this->subscription();

        if ($subscription === null) {
            session()->flash('error', 'That request no longer exists.');
            $this->redirectRoute('admin.subscription.index', navigate: true);

            return;
        }

        try {
            $decision($subscription);
            session()->flash('success', "The {$subscription->plan_name} subscription of \"{$subscription->seller->store_name}\" was {$outcome}.");
        } catch (SubscriptionBlockedException $e) {
            session()->flash('error', $e->getMessage());
        }

        $this->redirectRoute('admin.subscription.show', ['id' => $this->subscriptionId], navigate: true);
    }

    private function subscription(): ?SellerSubscription
    {
        return app(SubscriptionRepositoryContract::class)->find($this->subscriptionId);
    }
}
