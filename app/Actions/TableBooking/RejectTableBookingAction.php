<?php

declare(strict_types=1);

namespace App\Actions\TableBooking;

use App\Actions\TableBooking\Concerns\MovesTableBookings;
use App\Enums\BookingActor;
use App\Enums\TableBookingStatus;
use App\Models\TableBooking;

/** The restaurant refuses a request, with a reason for the customer. Frees the table. */
final class RejectTableBookingAction
{
    use MovesTableBookings;

    public function handle(TableBooking $booking, ?string $reason): TableBooking
    {
        return $this->move($booking, TableBookingStatus::Rejected, BookingActor::Provider, $this->requireReason($reason));
    }
}
