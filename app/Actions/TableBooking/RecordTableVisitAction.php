<?php

declare(strict_types=1);

namespace App\Actions\TableBooking;

use App\Actions\TableBooking\Concerns\MovesTableBookings;
use App\Booking\StoredTime;
use App\Enums\BookingActor;
use App\Enums\TableBookingStatus;
use App\Exceptions\TableBookingRefusedException;
use App\Models\TableBooking;
use App\Support\IstDate;

/**
 * What happened on the day: the party arrived, finished, or never came.
 * Arrived counts from the booked day on, because guests come early; a no-show
 * only once the booked time has passed.
 */
final class RecordTableVisitAction
{
    use MovesTableBookings;

    public const RESULTS = [TableBookingStatus::Arrived, TableBookingStatus::Completed, TableBookingStatus::NoShow];

    public function handle(TableBooking $booking, TableBookingStatus $result): TableBooking
    {
        if (! in_array($result, self::RESULTS, true)) {
            throw new TableBookingRefusedException('That is not something to record about a visit.', 'status');
        }

        return $this->move($booking, $result, BookingActor::Provider, check: function (TableBooking $row) use ($result): void {
            $refusal = $this->tooEarly($row, $result);

            if ($refusal !== null) {
                throw new TableBookingRefusedException($refusal, 'status');
            }
        });
    }

    /** Why it cannot be recorded yet, or null. Also tells the screen which button to hold back. */
    public function tooEarly(TableBooking $booking, TableBookingStatus $result): ?string
    {
        return match (true) {
            $result === TableBookingStatus::Arrived && $booking->starts_at->isAfter(IstDate::today()->endOfDay()) => 'Guests can be marked as arrived from '.IstDate::date($booking->starts_at).'.',
            $result === TableBookingStatus::NoShow && $booking->starts_at > StoredTime::now() => 'A no-show can be marked after '.IstDate::dateTime($booking->starts_at).'.',
            default => null,
        };
    }
}
