<?php

declare(strict_types=1);

namespace App\Actions\TableBooking;

use App\Actions\TableBooking\Concerns\MovesTableBookings;
use App\Enums\BookingActor;
use App\Enums\TableBookingStatus;
use App\Models\TableBooking;

/**
 * The restaurant or the admin calls a booking off, with a reason the customer
 * reads. What each may cancel is TableBookingStateMachine's to say.
 */
final class CancelTableBookingAsStaffAction
{
    use MovesTableBookings;

    public function handle(TableBooking $booking, BookingActor $actor, ?string $reason): TableBooking
    {
        return $this->move($booking, TableBookingStatus::Cancelled, $actor, $this->requireReason($reason));
    }
}
