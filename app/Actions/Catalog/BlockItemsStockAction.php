<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Repositories\Contracts\ItemRepositoryContract;
use Illuminate\Support\Facades\DB;

/**
 * Admin's force out-of-stock applied to a set of rows at once — the bulk screen
 * behind menu 5.
 *
 * It is its own use case rather than a loop in the Livewire component, because
 * "withdraw these items from sale" is a decision with a rule of its own: it is
 * all-or-nothing, so a half-applied withdrawal cannot be left behind. Each row
 * still goes through BlockItemStockAction, so the single-item rule is written
 * once.
 */
final class BlockItemsStockAction
{
    public function __construct(
        private readonly ItemRepositoryContract $items,
        private readonly BlockItemStockAction $blockOne,
    ) {}

    /**
     * @param  list<int>  $itemIds
     * @return int how many rows actually changed
     *
     * The ids are taken as given — this is an admin use case, and the panel sits
     * behind EnsureAdmin. A seller screen reusing this MUST narrow the ids to
     * its own store first, or it is an IDOR on someone else's catalog.
     */
    public function handle(array $itemIds, bool $blocked = true): int
    {
        $items = $this->items->findMany($itemIds);

        if ($items->isEmpty()) {
            return 0;
        }

        return DB::transaction(function () use ($items, $blocked): int {
            $changed = 0;

            foreach ($items as $item) {
                // Already in the wanted state: skip it, so the count is honest.
                if ((bool) $item->is_stock_blocked === $blocked) {
                    continue;
                }

                $this->blockOne->handle($item, $blocked);
                $changed++;
            }

            return $changed;
        });
    }
}
