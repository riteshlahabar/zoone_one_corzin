<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Actions\Lodging\Concerns\MovesLodgingBookings;
use App\Enums\BookingActor;
use App\Enums\LodgingBookingStatus;
use App\Models\LodgingBooking;

/**
 * Answer 7: a booking still unpaid after the payment window is cancelled and
 * its rooms freed. Called by CancelUnpaidAction only.
 */
final class CancelUnpaidLodgingBookingAction
{
    use MovesLodgingBookings;

    public function handle(LodgingBooking $booking, string $reason): LodgingBooking
    {
        return $this->move((int) $booking->id, [], LodgingBookingStatus::Cancelled, BookingActor::System, $reason);
    }
}
