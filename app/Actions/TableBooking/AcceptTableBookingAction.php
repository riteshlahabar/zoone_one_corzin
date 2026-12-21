<?php

declare(strict_types=1);

namespace App\Actions\TableBooking;

use App\Actions\TableBooking\Concerns\MovesTableBookings;
use App\Enums\BookingActor;
use App\Enums\TableBookingStatus;
use App\Models\TableBooking;

/** The restaurant accepts a request. Its table has been held since it was made. */
final class AcceptTableBookingAction
{
    use MovesTableBookings;

    public function handle(TableBooking $booking): TableBooking
    {
        return $this->move($booking, TableBookingStatus::Confirmed, BookingActor::Provider);
    }
}
