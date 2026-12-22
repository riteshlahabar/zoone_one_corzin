<?php

declare(strict_types=1);

namespace App\TableBooking;

use App\Booking\StoredTime;
use App\Enums\BookingActor;
use App\Enums\TableBookingStatus;
use App\Models\TableBooking;
use App\StateMachine\TableBookingStateMachine;

/**
 * Until when the customer may cancel or move a booking. A booking not paid
 * yet, or a request the restaurant has not answered, can be withdrawn until
 * its time comes; anything else closes TableBookingSettings::CHANGE_CUTOFF_MINUTES before it.
 */
final class TableBookingCutoff
{
    public function __construct(private readonly TableBookingStateMachine $machine) {}

    /** Why the customer cannot cancel, or null when they can. */
    public function cancelRefusal(TableBooking $booking): ?string
    {
        if (! $this->machine->allows($booking->current_status, TableBookingStatus::Cancelled, BookingActor::Customer)) {
            return 'This booking can no longer be cancelled.';
        }

        return in_array($booking->current_status, [TableBookingStatus::PendingPayment, TableBookingStatus::Requested], true) || ! $this->isTooLate($booking)
            ? null
            : 'You can cancel until '.TableBookingSettings::cutoffLabel().' before the booking. Please call the restaurant.';
    }

    /** Why the customer cannot change the time, or null when they can. */
    public function changeRefusal(TableBooking $booking): ?string
    {
        if (! in_array($booking->current_status, [TableBookingStatus::Requested, TableBookingStatus::Confirmed], true)) {
            return 'This booking can no longer be changed.';
        }

        return $this->isTooLate($booking)
            ? 'You can change the time until '.TableBookingSettings::cutoffLabel().' before the booking. Please call the restaurant.'
            : null;
    }

    private function isTooLate(TableBooking $booking): bool
    {
        return StoredTime::now()->addMinutes(TableBookingSettings::CHANGE_CUTOFF_MINUTES) > $booking->starts_at;
    }
}
