<?php

declare(strict_types=1);

namespace App\Actions\Engagement;

use App\Enums\ReviewStatus;
use App\Models\Review;

/**
 * Changes the rating and words of a review the caller already loaded through
 * ReviewRepository::findForCustomer(). Nothing else on the row can move: the
 * store, order and item a review is about are fixed when it is filed.
 */
final class UpdateReviewAction
{
    /**
     * An edit is a new review as far as moderation goes: the rule that
     * decided the first status decides again, so a published 5★ cannot be
     * rewritten into an unchecked 1★. A review an admin hid stays hidden —
     * editing is not a way round the admin.
     */
    public function handle(Review $review, int $rating, string $body): Review
    {
        $review->fill(['rating' => $rating, 'body' => $body]);

        if ($review->status !== ReviewStatus::Hidden) {
            $review->status = ReviewStatus::forNewRating($rating);
            $review->hide_reason = null;
            $review->moderated_at = null;
            $review->moderated_by = null;
        }

        $review->save();

        return $review;
    }
}
