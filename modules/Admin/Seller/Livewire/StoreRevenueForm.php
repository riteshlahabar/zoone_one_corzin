<?php

declare(strict_types=1);

namespace Modules\Admin\Seller\Livewire;

use App\Actions\Seller\RecordSellerEventAction;
use App\Actions\Subscription\ManageStoreSubscriptionAction;
use App\Enums\RevenueModel;
use App\Enums\SellerEvent;
use App\Exceptions\SubscriptionBlockedException;
use App\Models\Seller;
use App\Models\SubscriptionPlan;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Repositories\Contracts\SubscriptionRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Requirements 6.2–6.3, 6.7–6.8 and 11.8–11.10: one store's revenue model,
 * and assigning it a subscription with a manual payment record.
 */
#[Layout('cuba.layouts.master')]
class StoreRevenueForm extends Component
{
    #[Locked]
    public int $sellerId;

    public string $revenueModel = '';

    public string $planId = '';

    public string $paymentReference = '';

    public string $note = '';

    public function mount(int $id): void
    {
        $store = Seller::query()->find($id);
        abort_if($store === null, 404);

        $this->sellerId = $id;
        $this->revenueModel = ($store->revenue_model ?? RevenueModel::SubscriptionCommission)->value;
    }

    public function saveModel(): void
    {
        $this->validate(['revenueModel' => ['required', Rule::enum(RevenueModel::class)]], ['revenueModel.*' => 'Choose a revenue model.']);

        $store = $this->store();
        $model = RevenueModel::from($this->revenueModel);

        if ($store->revenue_model !== $model) {
            $store->forceFill(['revenue_model' => $model->value])->save();
            app(RecordSellerEventAction::class)->handle((int) $store->id, SellerEvent::RevenueModelChanged, auth()->user(), null, ['model' => $model->label()]);
        }

        session()->flash('success', "\"{$store->store_name}\" now uses: {$model->label()}.");
        $this->redirectRoute('admin.seller.revenue', ['id' => $this->sellerId], navigate: true);
    }

    public function assign(): void
    {
        $this->validate(
            [
                'planId' => ['required', 'integer', Rule::exists('subscription_plans', 'id')],
                'paymentReference' => ['nullable', 'string', 'max:100'],
                'note' => ['nullable', 'string', 'max:500'],
            ],
            ['planId.*' => 'Choose a plan.', 'paymentReference.max' => 'Keep the reference under 100 characters.', 'note.max' => 'Keep the note under 500 characters.'],
        );

        // Point 71: a Commission-only store has no subscription records.
        if (! ($this->store()->revenue_model ?? RevenueModel::SubscriptionCommission)->needsSubscription()) {
            $this->addError('planId', 'This store is Commission only, so it has no subscription.');

            return;
        }

        try {
            $s = app(ManageStoreSubscriptionAction::class)->assign(
                $this->store(),
                SubscriptionPlan::query()->findOrFail((int) $this->planId),
                $this->paymentReference,
                auth()->user(),
                $this->note,
            );
        } catch (SubscriptionBlockedException $e) {
            $this->addError('planId', $e->getMessage());

            return;
        }

        session()->flash('success', "{$s->plan_name} assigned to \"{$this->store()->store_name}\".");
        $this->redirectRoute('admin.seller.revenue', ['id' => $this->sellerId], navigate: true);
    }

    public function render(): View
    {
        $store = $this->store();
        $repo = app(SubscriptionRepositoryContract::class);

        return view('admin::seller.revenue', [
            'store' => $store,
            'models' => RevenueModel::options(),
            'plans' => $repo->activePlans($store->category_id === null ? null : (int) $store->category_id, false),
            'running' => $repo->runningFor((int) $store->id),
            'history' => $repo->historyFor((int) $store->id, 10),
            'rates' => app(SellerRepositoryContract::class)->commissionByCategory($store),
        ])->layoutData([
            'pageTitle' => 'Revenue & subscription',
            'breadcrumbs' => [['label' => 'Stores', 'route' => 'admin.seller.index'], ['label' => $store->store_name]],
        ]);
    }

    private function store(): Seller
    {
        return Seller::query()->findOrFail($this->sellerId);
    }
}
