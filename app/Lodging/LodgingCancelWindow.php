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
            ? $this->closesOnceAccepted($booking->arrives_at, $booking->cancel_window_hours)
            : $booking->check_in->endOfDay();
    }

    public function isOpen(LodgingBooking $booking): bool
    {
        return $this->refusal($booking) === null;
    }

    /**
     * "You can cancel until 24/12/2026 12:00 PM." while the customer can; null
     * once they cannot. Before the lodge accepts it gives both limits, because
     * accepting changes the time.
     */
    public function notice(LodgingBooking $booking): ?string
    {
        return match (true) {
            ! $this->isOpen($booking) => null,
            $booking->current_status === LodgingBookingStatus::Confirmed => 'You can cancel until '.IstDate::dateTime($this->closesAt($booking)).'.',
            default => $this->bothLimits($this->closesAt($booking), $this->closesOnceAccepted($booking->arrives_at, $booking->cancel_window_hours)),
        };
    }

    /** What notice() will say of this stay once it is booked, for the customer to read before paying. */
    public function noticeBeforeBooking(Stay $stay, LodgingSettings $terms): string
    {
        return $this->bothLimits(
            $stay->checkIn->endOfDay(),
            $this->closesOnceAccepted($stay->checkIn->setTimeFromTimeString($terms->checkInTime), $terms->cancelWindowHours),
        );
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

    private function closesOnceAccepted(CarbonImmutable $arrivesAt, int $cancelWindowHours): CarbonImmutable
    {
        return $arrivesAt->subHours($cancelWindowHours);
    }

    private function bothLimits(CarbonImmutable $whileWaiting, CarbonImmutable $onceAccepted): string
    {
        return 'You can cancel until the lodge accepts, at the latest '.IstDate::dateTime($whileWaiting).'. '
            .(IstDate::now() > $onceAccepted
                ? 'Once it accepts, you cannot cancel.'
                : 'After it accepts, you can cancel until '.IstDate::dateTime($onceAccepted).'.');
    }
}
