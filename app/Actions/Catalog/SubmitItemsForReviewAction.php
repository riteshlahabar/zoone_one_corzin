<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Exceptions\ItemTransitionDeniedException;
use App\Models\User;
use App\Repositories\Contracts\ItemRepositoryContract;
use Illuminate\Support\Facades\DB;

/**
 * A set of rows handed to admin for a decision at once — a seller writes a
 * shelf of drafts and submits the lot, rather than opening each one.
 *
 * Unlike the other bulk actions this one is **not** all-or-nothing on a row
 * that is simply ineligible: a selection will usually mix drafts with rows that
 * are already published, and refusing the whole batch over those would make the
 * button useless. An already-queued or published row is skipped and counted,
 * so the seller is told exactly how many moved. A genuine failure still rolls
 * the transaction back.
 */
final class SubmitItemsForReviewAction
{
    public function __construct(
        private readonly ItemRepositoryContract $items,
        private readonly SubmitItemForReviewAction $submitOne,
    ) {}

    /**
     * @param  list<int>  $itemIds
     * @return array{submitted: int, skipped: int}
     *
     * The ids are taken as given. A seller screen MUST narrow them with
     * ItemRepositoryContract::idsOwnedBySeller() first.
     */
    public function handle(array $itemIds, User $by): array
    {
        $items = $this->items->findMany($itemIds);

        if ($items->isEmpty()) {
            return ['submitted' => 0, 'skipped' => 0];
        }

        return DB::transaction(function () use ($items, $by): array {
            $submitted = 0;
            $skipped = 0;

            foreach ($items as $item) {
                try {
                    $this->submitOne->handle($item, $by);
                    $submitted++;
                } catch (ItemTransitionDeniedException) {
                    // Not a failure: this row simply was not a draft.
                    $skipped++;
                }
            }

            return ['submitted' => $submitted, 'skipped' => $skipped];
        });
    }
}
