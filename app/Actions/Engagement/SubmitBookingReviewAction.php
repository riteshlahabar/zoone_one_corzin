<?php

declare(strict_types=1);

namespace App\Actions\Engagement;

use App\Enums\BookingStatus;
use App\Exceptions\ReviewBlockedException;
use App\Models\Review;
use App\Models\User;
use App\Repositories\Contracts\BookingRepositoryContract;
use App\Repositories\Contracts\ReviewRepositoryContract;

/**
 * Files the one review a completed booking takes (owner, 16-12-2026).
 *
 * The booking is loaded through the customer-scoped lookup, so a posted id
 * outside the account finds nothing, and the store and the service are read
 * off it. A booked package is reviewed as the service it belongs to.
 */
final class SubmitBookingReviewAction
{
    public function __construct(
        private readonly BookingRepositoryContract $bookings,
        private readonly ReviewRepositoryContract $reviews,
        private readonly ReviewWriter $writer,
    ) {}

    public function handle(User $customer, int $bookingId, int $rating, string $body): Review
    {
        $booking = $this->bookings->findForCustomer($bookingId, (int) $customer->id);

        if ($booking === null || $booking->status !== BookingStatus::Completed) {
            throw ReviewBlockedException::bookingNotReviewable();
        }

        if ($this->reviews->existsForBooking($bookingId)) {
            throw ReviewBlockedException::bookingAlreadyReviewed();
        }

        return $this->writer->write($customer, [
            'seller_id' => (int) $booking->seller_id,
            'item_id' => (int) $booking->service_item_id,
            'booking_id' => (int) $booking->id,
        ], $rating, $body, ReviewBlockedException::bookingAlreadyReviewed());
    }
}
