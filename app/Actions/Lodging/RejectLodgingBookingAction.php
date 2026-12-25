<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Actions\Lodging\Concerns\MovesLodgingBookings;
use App\Enums\BookingActor;
use App\Enums\LodgingBookingStatus;
use App\Exceptions\LodgingRefusedException;
use App\Models\LodgingBooking;

/**
 * The lodge refuses a request, with a reason for the customer. Frees its rooms
 * and refunds it in full.
 */
final class RejectLodgingBookingAction
{
    use MovesLodgingBookings;

    /** @throws LodgingRefusedException on `reason` (5 to 500 characters), `booking` (not this lodge's) or `status` (not waiting for an answer any more) */
    public function handle(int $sellerId, int $bookingId, ?string $reason): LodgingBooking
    {
        $reason = trim((string) $reason);

        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 500) {
            throw new LodgingRefusedException('Give a reason of 5 to 500 characters. The customer reads it.', 'reason');
        }

        return $this->move($bookingId, ['seller_id' => $sellerId], LodgingBookingStatus::Rejected, BookingActor::Provider, $reason);
    }
}
