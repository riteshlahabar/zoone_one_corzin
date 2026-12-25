<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Actions\Lodging\Concerns\MovesLodgingBookings;
use App\Enums\BookingActor;
use App\Enums\LodgingBookingStatus;
use App\Models\LodgingBooking;

/**
 * The online payment was captured, so the booking goes to the lodge to accept.
 * Called by ConfirmCheckoutPaymentAction only.
 */
final class RecordLodgingPaymentAction
{
    use MovesLodgingBookings;

    public function handle(LodgingBooking $booking): LodgingBooking
    {
        return $this->move((int) $booking->id, [], LodgingBookingStatus::Requested, BookingActor::System);
    }
}
