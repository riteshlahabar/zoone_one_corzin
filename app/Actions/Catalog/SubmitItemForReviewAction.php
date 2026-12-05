<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Catalog\Concerns\ChangesItemStatus;
use App\Enums\ItemStatus;
use App\Exceptions\ItemTransitionDeniedException;
use App\Models\Item;
use App\Models\User;

/**
 * The seller's own moderation move: a Draft, or a row that came back Rejected,
 * is handed to admin for a decision.
 *
 * It is the mirror of PublishItemAction and RejectItemAction, which are admin's.
 * A seller has exactly this one transition and cannot publish its own row, which
 * is why the panel never offers Published as a target.
 */
final class SubmitItemForReviewAction
{
    use ChangesItemStatus;

    /** @throws ItemTransitionDeniedException */
    public function handle(Item $item, User $by): Item
    {
        /*
         * The previous rejection reason is cleared deliberately: once the item
         * is back in the queue the reason describes a version admin has not
         * seen, and leaving it would show the seller a stale complaint about
         * something they have already fixed.
         */
        return $this->applyStatus(
            item: $item,
            target: ItemStatus::PendingReview,
            by: $by,
            reason: null,
        );
    }
}
