<?php

declare(strict_types=1);

namespace App\Actions\Engagement;

use App\Enums\ReviewStatus;
use App\Exceptions\ReviewBlockedException;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Writes the one review an order line or a completed booking takes. Every id
 * comes from the caller's trusted record — SubmitReviewAction (order lines)
 * or SubmitBookingReviewAction (bookings) — never from a form.
 */
final class ReviewWriter
{
    /** @param  array{seller_id: int, item_id: int, order_id?: int, booking_id?: int}  $about */
    public function write(User $customer, array $about, int $rating, string $body, ReviewBlockedException $ifTaken): Review
    {
        $review = new Review(['rating' => $rating, 'body' => $body]);
        $review->customer_id = (int) $customer->id;
        $review->seller_id = $about['seller_id'];
        $review->item_id = $about['item_id'];
        $review->order_id = $about['order_id'] ?? null;
        $review->booking_id = $about['booking_id'] ?? null;
        // 4★ and up go live at once; 1–3★ wait for an admin (decided 09-12-2026).
        $review->status = ReviewStatus::forNewRating($rating);

        try {
            $review->save();
        } catch (UniqueConstraintViolationException) {
            // Two submits raced past the caller's check; the index held.
            throw $ifTaken;
        }

        return $review;
    }
}
