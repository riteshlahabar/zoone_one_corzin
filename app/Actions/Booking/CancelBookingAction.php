<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Booking\Concerns\ChangesBookingStatus;
use App\Enums\BookingActor;
use App\Enums\BookingEventKind;
use App\Enums\BookingStatus;
use App\Models\Booking;

/**
 * The customer withdraws a booking — free, any time before the provider
 * starts. No refund step: nothing was collected (pay after service).
 */
final class CancelBookingAction
{
    use ChangesBookingStatus;

    public function handle(Booking $booking, ?string $reason, ?string $note = null): Booking
    {
        $reason = $this->requireReason($reason, 'Choose a reason for cancelling.');
        $note = trim((string) $note);

        return $this->move(
            $booking,
            BookingStatus::Cancelled,
            BookingActor::Customer,
            BookingEventKind::Cancelled,
            $note === '' ? $reason : "{$reason} — {$note}",
        );
    }
}
