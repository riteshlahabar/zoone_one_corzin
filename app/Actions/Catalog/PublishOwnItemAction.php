<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Catalog\Concerns\ChangesItemStatus;
use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\User;

/**
 * A seller's own item becomes a complete listing ("Published") as soon as it
 * is saved — no review queue (decided 09-12-2026) and no plan check: since
 * 12-12-2026 the seller publishes the whole store, and the subscription is
 * checked then (point 9 / requirement 12). Customers see the listing only
 * while its store is published.
 *
 * A Draft, a row still sitting in the old PendingReview queue, or a row
 * rejected under the old admin review (removed 12-12-2026, decision 9) is
 * published. A row that is already Published is returned untouched. An
 * earlier admin withdrawal (is_stock_blocked) still holds: the seller cannot
 * lift it.
 */
final class PublishOwnItemAction
{
    use ChangesItemStatus;

    /** Statuses a seller's save moves to Published. */
    private const PUBLISHABLE = [ItemStatus::Draft, ItemStatus::PendingReview, ItemStatus::Rejected];

    public function handle(Item $item, User $by): Item
    {
        if (! $this->publishable($item)) {
            return $item;
        }

        return $this->applyStatus(item: $item, target: ItemStatus::Published, by: $by);
    }

    public function publishable(Item $item): bool
    {
        return in_array($item->status, self::PUBLISHABLE, true)
            && $item->isFiledUnderSubcategory()
            && $this->hasSomethingToSell($item);
    }

    /**
     * Why ZooneOne, not the seller, keeps this row off the storefront — the
     * reason the list shows on a disabled Publish button. Null when nothing
     * but (possibly) the plan stands in the way. PublishOwnItemsAction skips
     * any row with a reason, so the browser cannot get round it.
     */
    public function blockReason(Item $item): ?string
    {
        return match (true) {
            (bool) $item->is_stock_blocked => 'Withdrawn from sale by ZooneOne.',
            ! $item->isFiledUnderSubcategory() => 'Choose a subcategory first: edit it and pick one.',
            ! $this->hasSomethingToSell($item) => 'Add at least one variation first.',
            default => null,
        };
    }

    /** True when this row would go live but for the store's missing plan. */
    /** A Variable product sells only through its variations (point 19). */
    private function hasSomethingToSell(Item $item): bool
    {
        return ! $item->isVariable() || $item->variants()->exists();
    }
}
