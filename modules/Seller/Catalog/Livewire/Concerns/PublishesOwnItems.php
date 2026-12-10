<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Actions\Catalog\PublishOwnItemAction;
use App\Actions\Catalog\PublishOwnItemsAction;
use App\Actions\Catalog\UnpublishOwnItemsAction;
use App\Models\Item;
use App\Repositories\Contracts\SubscriptionRepositoryContract;
use App\Support\SubscriptionGate;
use Illuminate\Support\Collection;

/**
 * The Publish / Unpublish buttons of a seller catalog list — one per row and
 * the two bulk ones. Every id is narrowed to this store (ownedIds) before an
 * Action sees it. Without a running plan a publish does nothing and opens
 * the plan popup instead; an unpublish never needs a plan.
 */
trait PublishesOwnItems
{
    /** The "Subscription required" popup, opened by a refused publish. */
    public bool $showPlanPopup = false;

    public function publishItem(int $id): void
    {
        if ($this->ownItem($id) === null) {
            session()->flash('error', 'That item is not in your catalog.');

            return;
        }

        $this->publishIds([$id]);
    }

    public function unpublishItem(int $id): void
    {
        if ($this->ownItem($id) === null) {
            session()->flash('error', 'That item is not in your catalog.');

            return;
        }

        $this->unpublishIds([$id]);
    }

    public function closePlanPopup(): void
    {
        $this->showPlanPopup = false;
    }

    /** Why the row's Publish button is disabled, or null when it is not. */
    public function publishBlockReason(Item $row): ?string
    {
        return app(PublishOwnItemAction::class)->blockReason($row);
    }

    /** The plans listed in the popup; empty while it is closed. */
    public function popupPlans(): Collection
    {
        return $this->showPlanPopup
            ? app(SubscriptionRepositoryContract::class)->activePlans()
            : collect();
    }

    /** @param  list<int>  $ids */
    protected function publishIds(array $ids): void
    {
        if (! app(SubscriptionGate::class)->allowsPublishing($this->storeId())) {
            $this->showPlanPopup = true;

            return;
        }

        $result = app(PublishOwnItemsAction::class)->handle($this->ownedIds($ids), auth()->user());
        $live = $result['published'];
        $skipped = $result['skipped'];

        session()->flash(
            $live > 0 ? 'success' : 'error',
            $live === 0
                ? 'Nothing was published. Those items are already live, or ZooneOne has taken them down.'
                : $live.' '.str('item')->plural($live).' published.'
                    .($skipped > 0 ? " {$skipped} already live or held by ZooneOne were left alone." : ''),
        );

        $this->clearSelection();
    }

    /** @param  list<int>  $ids */
    protected function unpublishIds(array $ids): void
    {
        $result = app(UnpublishOwnItemsAction::class)->handle($this->ownedIds($ids), auth()->user());
        $done = $result['unpublished'];

        session()->flash(
            $done > 0 ? 'success' : 'error',
            $done === 0
                ? 'Nothing was unpublished. Those items are not live.'
                : $done.' '.str('item')->plural($done).' unpublished and moved back to drafts.',
        );

        $this->clearSelection();
    }
}
