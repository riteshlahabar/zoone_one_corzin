<?php

declare(strict_types=1);

namespace Modules\Seller\Store\Livewire;

use App\Actions\Seller\PublishStoreAction;
use App\Repositories\Contracts\SubscriptionRepositoryContract;
use App\Support\SubscriptionGate;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Store Management → View (requirements 8, 9, 11, 12, 13): the store's
 * details, business type, categories, address, listings against the admin's
 * minimum with a progress bar and the message for what is missing, the
 * commission (read-only), the subscription where plans apply, and Publish
 * Store / Unpublish Store. The button is disabled below the minimum, and
 * PublishStoreAction checks everything again on the backend.
 */
#[Layout('cuba.layouts.master')]
final class StoreView extends Component
{
    use Concerns\ManagesOwnStores;

    #[Locked]
    public int $storeId;

    /** Shown when publishing stopped only for want of a subscription. */
    public bool $needsPlan = false;

    public function mount(int $id): void
    {
        $this->storeId = (int) $this->ownStore($id)->id;
    }

    public function publish(): void
    {
        $this->needsPlan = false;

        try {
            app(PublishStoreAction::class)->publish($this->ownStore($this->storeId), auth()->user());
            session()->flash('success', 'Your store is published and visible to customers.');
        } catch (InvalidArgumentException $e) {
            $this->needsPlan = $e->getCode() === PublishStoreAction::NEEDS_PLAN;
            session()->flash('error', $e->getMessage());
        }
    }

    public function unpublish(): void
    {
        app(PublishStoreAction::class)->unpublish($this->ownStore($this->storeId), auth()->user());
        session()->flash('success', 'Your store is unpublished. Customers no longer see it or its listings; nothing was deleted.');
    }

    public function render(): View
    {
        $store = $this->ownStore($this->storeId);
        $facts = $this->storeFacts($store);
        $gate = app(SubscriptionGate::class);
        $subscriptions = app(SubscriptionRepositoryContract::class);

        return view('seller-store::stores.view', [
            'store' => $store,
            ...$facts,
            'plansApply' => $gate->enforced(),
            'running' => $subscriptions->runningFor((int) $store->id),
            'plans' => $this->needsPlan ? $subscriptions->activePlans($store->category_id === null ? null : (int) $store->category_id, false) : collect(),
        ])->layoutData([
            'pageTitle' => $store->store_name,
            'breadcrumbs' => [['label' => 'Store Management'], ['label' => 'All stores', 'route' => 'seller.stores.index'], ['label' => $store->store_name]],
        ]);
    }
}
