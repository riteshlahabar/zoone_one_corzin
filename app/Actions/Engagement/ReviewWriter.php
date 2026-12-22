<?php

declare(strict_types=1);

namespace App\Actions\Engagement;

use App\Enums\ReviewSource;
use App\Enums\ReviewStatus;
use App\Exceptions\ReviewBlockedException;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Writes one review of an order line, a completed booking, or the shop behind
 * either or behind a completed table booking. Every id comes from the caller's
 * trusted record — SubmitReviewAction (order lines), SubmitBookingReviewAction
 * (bookings) or RatePurchaseAction (the whole order or booking, or the table
 * booking's shop) — never from a form.
 */
final class ReviewWriter
{
    public function __construct(private readonly CloseReviewPromptAction $closePrompt) {}

    /** @param  array{seller_id: int, item_id: int|null, order_id?: int, booking_id?: int, table_booking_id?: int}  $about  no item: the shop */
    public function write(User $customer, array $about, int $rating, string $body, ReviewBlockedException $ifTaken): Review
    {
        $source = match (true) {
            isset($about['booking_id']) => ReviewSource::Booking,
            isset($about['table_booking_id']) => ReviewSource::TableBooking,
            default => ReviewSource::Order,
        };
        $sourceId = $about[$source->column()];

        $review = new Review(['rating' => $rating, 'body' => $body]);
        $review->customer_id = (int) $customer->id;
        $review->seller_id = $about['seller_id'];
        $review->item_id = $about['item_id'];
        $review->order_id = $about['order_id'] ?? null;
        $review->booking_id = $about['booking_id'] ?? null;
        $review->table_booking_id = $about['table_booking_id'] ?? null;
        // Unique, so an order or a booking takes one review of its shop.
        $review->store_review_key = $about['item_id'] === null ? "{$source->value}-{$sourceId}" : null;
        // 4★ and up go live at once; 1–3★ wait for an admin (decided 09-12-2026).
        $review->status = ReviewStatus::forNewRating($rating);

        try {
            $review->save();
        } catch (UniqueConstraintViolationException) {
            // Two submits raced past the caller's check; the index held.
            throw $ifTaken;
        }

        // Any review ends the popup for that order; the rest stays on its button.
        $this->closePrompt->handle($source, $sourceId);

        return $review;
    }
}
