<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Booking\Concerns\ChangesBookingStatus;
use App\Enums\BookingActor;
use App\Enums\BookingEventKind;
use App\Enums\BookingStatus;
use App\Models\Booking;

/**
 * Requirements 13.2–13.4: admin cancels a booking; a reason is required.
 * No reassignment. A booking paid online is refunded by the status change.
 */
final class AdminCancelBookingAction
{
    use ChangesBookingStatus;

    public function handle(Booking $booking, ?string $reason): Booking
    {
        $reason = $this->requireReason($reason, 'Enter the reason for cancelling this booking.');

        return $this->move($booking, BookingStatus::Cancelled, BookingActor::Admin, BookingEventKind::AdminCancelled, $reason);
    }
}
