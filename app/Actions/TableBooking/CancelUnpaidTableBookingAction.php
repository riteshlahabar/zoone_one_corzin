<?php

declare(strict_types=1);

namespace App\Actions\TableBooking;

use App\Actions\TableBooking\Concerns\MovesTableBookings;
use App\Enums\BookingActor;
use App\Enums\TableBookingStatus;
use App\Models\TableBooking;

/** Answer 7: a table booking still unpaid after the payment window is cancelled and its table freed. */
final class CancelUnpaidTableBookingAction
{
    use MovesTableBookings;

    public function handle(TableBooking $booking, string $reason): TableBooking
    {
        return $this->move($booking, TableBookingStatus::Cancelled, BookingActor::System, $reason);
    }
}
