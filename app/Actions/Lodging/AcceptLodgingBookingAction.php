<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Actions\Lodging\Concerns\MovesLodgingBookings;
use App\Enums\BookingActor;
use App\Enums\LodgingBookingStatus;
use App\Exceptions\LodgingRefusedException;
use App\Models\LodgingBooking;

/**
 * The lodge accepts a request. Its rooms have been held since it was made.
 */
final class AcceptLodgingBookingAction
{
    use MovesLodgingBookings;

    /** @throws LodgingRefusedException on `booking` (not this lodge's) or `status` (not waiting for an answer any more) */
    public function handle(int $sellerId, int $bookingId): LodgingBooking
    {
        return $this->move($bookingId, ['seller_id' => $sellerId], LodgingBookingStatus::Confirmed, BookingActor::Provider);
    }
}
