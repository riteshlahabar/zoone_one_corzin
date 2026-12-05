<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Repositories\Contracts\ItemRepositoryContract;
use Illuminate\Support\Facades\DB;

/**
 * The seller's own in-stock flag applied to a set of rows at once — "sold out
 * for today" across a shelf, which is the single most repeated catalog job in
 * a shop.
 *
 * It is its own use case rather than a loop in a Livewire component for the
 * same reason as BlockItemsStockAction: it is all-or-nothing, so a half-applied
 * change cannot be left behind. Each row still goes through ToggleStockAction,
 * so the single-item rule is written once.
 *
 * It does not touch is_stock_blocked. That flag is admin's withdrawal, and a
 * seller marking a withdrawn row back in stock still sells nothing — which is
 * exactly what Item::isSellable() enforces.
 */
final class SetItemsStockAction
{
    public function __construct(
        private readonly ItemRepositoryContract $items,
        private readonly ToggleStockAction $toggleOne,
    ) {}

    /**
     * @param  list<int>  $itemIds
     * @return int how many rows actually changed
     *
     * The ids are taken as given. A seller screen MUST narrow them with
     * ItemRepositoryContract::idsOwnedBySeller() first, or a tampered checkbox
     * reaches another store's catalog.
     */
    public function handle(array $itemIds, bool $inStock): int
    {
        $items = $this->items->findMany($itemIds);

        if ($items->isEmpty()) {
            return 0;
        }

        return DB::transaction(function () use ($items, $inStock): int {
            $changed = 0;

            foreach ($items as $item) {
                // Already in the wanted state: skip it, so the count is honest.
                if ((bool) $item->is_in_stock === $inStock) {
                    continue;
                }

                $this->toggleOne->handle($item, $inStock);
                $changed++;
            }

            return $changed;
        });
    }
}
