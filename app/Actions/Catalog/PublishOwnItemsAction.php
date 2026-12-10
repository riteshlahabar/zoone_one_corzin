<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Catalog\Concerns\CarriesStatusToChildren;
use App\Models\User;
use App\Repositories\Contracts\ItemRepositoryContract;
use Illuminate\Support\Facades\DB;

/**
 * Publish a ticked set of a seller's drafts at once — the list's row and bulk
 * Publish buttons, for rows saved without a plan or brought in by an import.
 *
 * Not all-or-nothing on an ineligible row: a selection will usually mix drafts
 * with rows already live or taken down by ZooneOne, so those are skipped and
 * counted rather than refusing the batch. A row ZooneOne withdrew, or any row
 * of a store not approved, is skipped too (PublishOwnItemAction::blockReason),
 * and a published row's variants or package tiers follow it.
 */
final class PublishOwnItemsAction
{
    use CarriesStatusToChildren;

    public function __construct(
        private readonly ItemRepositoryContract $items,
        private readonly PublishOwnItemAction $publishOne,
    ) {}

    /**
     * @param  list<int>  $itemIds
     * @return array{published: int, skipped: int}
     *
     * The ids are taken as given. A seller screen MUST narrow them with
     * ItemRepositoryContract::idsOwnedBySeller() first.
     */
    public function handle(array $itemIds, User $by): array
    {
        $items = $this->items->findMany($itemIds);

        return DB::transaction(function () use ($items, $by): array {
            $published = 0;
            $skipped = 0;

            foreach ($items as $item) {
                if ($this->publishOne->publishable($item) && $this->publishOne->blockReason($item) === null) {
                    $this->carryStatusToChildren($this->publishOne->handle($item, $by));
                    $published++;
                } else {
                    $skipped++;
                }
            }

            return ['published' => $published, 'skipped' => $skipped];
        });
    }
}
