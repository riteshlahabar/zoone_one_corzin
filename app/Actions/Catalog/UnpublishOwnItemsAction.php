<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\User;
use App\Repositories\Contracts\ItemRepositoryContract;
use Illuminate\Support\Facades\DB;

/**
 * Take a ticked set of a seller's live items off the storefront at once.
 * Rows that are not Published (drafts, takedowns) are skipped and counted.
 */
final class UnpublishOwnItemsAction
{
    public function __construct(
        private readonly ItemRepositoryContract $items,
        private readonly UnpublishOwnItemAction $unpublishOne,
    ) {}

    /**
     * @param  list<int>  $itemIds
     * @return array{unpublished: int, skipped: int}
     *
     * The ids are taken as given. A seller screen MUST narrow them with
     * ItemRepositoryContract::idsOwnedBySeller() first.
     */
    public function handle(array $itemIds, User $by): array
    {
        $items = $this->items->findMany($itemIds);

        return DB::transaction(function () use ($items, $by): array {
            $done = 0;
            $skipped = 0;

            foreach ($items as $item) {
                if ($this->unpublishOne->unpublishable($item)) {
                    $this->unpublishOne->handle($item, $by);
                    $done++;
                } else {
                    $skipped++;
                }
            }

            return ['unpublished' => $done, 'skipped' => $skipped];
        });
    }
}
