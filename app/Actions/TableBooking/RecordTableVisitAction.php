<?php

declare(strict_types=1);

namespace App\Actions\TableBooking;

use App\Actions\Engagement\OpenReviewPromptAction;
use App\Actions\TableBooking\Concerns\MovesTableBookings;
use App\Booking\StoredTime;
use App\Enums\BookingActor;
use App\Enums\TableBookingStatus;
use App\Exceptions\TableBookingRefusedException;
use App\Models\TableBooking;
use App\Support\IstDate;
use Illuminate\Support\Facades\DB;

/**
 * What happened on the day: the party arrived, finished, or never came.
 * Arrived counts from the booked day on, because guests come early; a no-show
 * only once the booked time has passed. Completed owes the customer the
 * review popup, written with the status.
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

        return DB::transaction(fn (): TableBooking => $this->record($booking, $result));
    }

    private function record(TableBooking $booking, TableBookingStatus $result): TableBooking
    {
        $row = $this->move($booking, $result, BookingActor::Provider, check: function (TableBooking $row) use ($result): void {
            $refusal = $this->tooEarly($row, $result);

            if ($refusal !== null) {
                throw new TableBookingRefusedException($refusal, 'status');
            }
        });

        if ($result === TableBookingStatus::Completed) {
            app(OpenReviewPromptAction::class)->handle($row);
        }

        return $row;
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
