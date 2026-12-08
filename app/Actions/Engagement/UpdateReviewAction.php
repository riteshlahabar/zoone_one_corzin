<?php

declare(strict_types=1);

namespace App\Actions\Engagement;

use App\Models\Review;

/**
 * Changes the rating and words of a review the caller already loaded through
 * ReviewRepository::findForCustomer(). Nothing else on the row can move: the
 * store, order and item a review is about are fixed when it is filed.
 */
final class UpdateReviewAction
{
    public function handle(Review $review, int $rating, string $body): Review
    {
        $review->fill(['rating' => $rating, 'body' => $body])->save();

        return $review;
    }
}
