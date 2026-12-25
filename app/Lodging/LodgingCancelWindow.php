<?php

declare(strict_types=1);

namespace App\Lodging;

use App\Enums\BookingActor;
use App\Enums\LodgingBookingStatus;
use App\Models\LodgingBooking;
use App\StateMachine\LodgingBookingStateMachine;
use App\Support\IstDate;
use Carbon\CarbonImmutable;

/**
 * Until when the customer may cancel, on the terms the booking was made on. A
 * booking not paid yet, or a request the lodge has not answered, can be
 * withdrawn until the end of the check-in date; a confirmed one until the
 * lodge's cancel window before the check-in date and time.
 */
final class LodgingCancelWindow
{
    public function __construct(private readonly LodgingBookingStateMachine $machine) {}

    /** The last moment the customer may cancel it as it stands now, whether or not that has passed. */
    public function closesAt(LodgingBooking $booking): CarbonImmutable
    {
        return $booking->current_status === LodgingBookingStatus::Confirmed
            ? $booking->arrives_at->subHours($booking->cancel_window_hours)
            : $booking->check_in->endOfDay();
    }

    public function isOpen(LodgingBooking $booking): bool
    {
        return $this->refusal($booking) === null;
    }

    /** "You can cancel until 24/12/2026 12:00 PM." while the customer can; null once they cannot. */
    public function notice(LodgingBooking $booking): ?string
    {
        return $this->isOpen($booking) ? 'You can cancel until '.IstDate::dateTime($this->closesAt($booking)).'.' : null;
    }

    /** Why the customer cannot cancel, or null when they can. */
    public function refusal(LodgingBooking $booking): ?string
    {
        if (! $this->machine->allows($booking->current_status, LodgingBookingStatus::Cancelled, BookingActor::Customer)) {
            return 'This booking can no longer be cancelled.';
        }

        return IstDate::now() > $this->closesAt($booking)
            ? 'This booking could be cancelled until '.IstDate::dateTime($this->closesAt($booking)).'. Please call the lodge.'
            : null;
    }
}
