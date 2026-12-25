<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Exceptions\LodgingRefusedException;
use App\Models\LodgingBooking;
use LogicException;

/**
 * The lodge refuses a request, with a reason for the customer. Frees its rooms
 * and refunds it in full.
 */
final class RejectLodgingBookingAction
{
    /** @throws LodgingRefusedException on `reason` (5 to 500 characters), `booking` (not this lodge's) or `status` (not waiting for an answer any more) */
    public function handle(int $sellerId, int $bookingId, ?string $reason): LodgingBooking
    {
        throw new LogicException('Lodging stage 2: not built yet.');
    }
}
