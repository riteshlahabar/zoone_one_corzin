<?php

declare(strict_types=1);

namespace App\Actions\TableBooking;

use App\Actions\TableBooking\Concerns\MovesTableBookings;
use App\Enums\BookingActor;
use App\Enums\TableBookingStatus;
use App\Exceptions\TableBookingRefusedException;
use App\Models\TableBooking;
use App\TableBooking\TableBookingCutoff;

/** The customer cancels, inside the cutoff. Frees the table. */
final class CancelTableBookingAction
{
    use MovesTableBookings;

    public function handle(TableBooking $booking): TableBooking
    {
        return $this->move($booking, TableBookingStatus::Cancelled, BookingActor::Customer, check: function (TableBooking $row): void {
            $refusal = app(TableBookingCutoff::class)->cancelRefusal($row);

            if ($refusal !== null) {
                throw new TableBookingRefusedException($refusal, 'cancel');
            }
        });
    }
}
