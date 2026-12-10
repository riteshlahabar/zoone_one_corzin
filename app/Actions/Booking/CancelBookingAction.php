<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Booking\Concerns\ChangesBookingStatus;
use App\Booking\BookingChangeGate;
use App\Enums\BookingActor;
use App\Enums\BookingEventKind;
use App\Enums\BookingStatus;
use App\Exceptions\BookingBlockedException;
use App\Models\Booking;

/**
 * The customer withdraws a booking — free, before the provider starts and
 * outside the provider's cancel cutoff (BookingChangeGate). No refund step:
 * nothing was collected (pay after service).
 */
final class CancelBookingAction
{
    use ChangesBookingStatus;

    public function handle(Booking $booking, ?string $reason, ?string $note = null): Booking
    {
        $verdict = app(BookingChangeGate::class)->cancel($booking);

        if ($verdict->notice !== null) {
            throw new BookingBlockedException($verdict->notice, 'reason');
        }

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
