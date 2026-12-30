<?php

declare(strict_types=1);

namespace App\Actions\Engagement;

use App\Enums\ReviewStatus;
use App\Exceptions\ReviewBlockedException;
use App\Models\Review;
use App\Models\User;
use App\Repositories\Contracts\OpenReviewRepositoryContract;
use App\Support\Review\OpenReviewSubject;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Files a signed-in customer's review of a petrol pump or a market yard trader,
 * a store or an entry the admin added. These types sell nothing on the app, so
 * no order or booking is asked for; one review per customer for each. A changed
 * mind goes through UpdateReviewAction.
 */
final class SubmitOpenReviewAction
{
    public function __construct(private readonly OpenReviewRepositoryContract $reviews) {}

    public function handle(User $customer, OpenReviewSubject $subject, int $rating, string $body): Review
    {
        if (! $this->reviews->isOpenFor($subject)) {
            throw ReviewBlockedException::notOpen();
        }

        $review = new Review(['rating' => $rating, 'body' => $body]);
        $review->customer_id = (int) $customer->id;
        $review->seller_id = $subject->sellerId;
        $review->place_id = $subject->placeId;
        $review->store_review_key = $subject->key((int) $customer->id);
        $review->status = ReviewStatus::forNewRating($rating);

        try {
            $review->save();
        } catch (UniqueConstraintViolationException) {
            throw ReviewBlockedException::everythingReviewed();
        }

        return $review;
    }
}
