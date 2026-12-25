<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Exceptions\LodgingRefusedException;
use App\Models\LodgingBooking;
use LogicException;

/**
 * The lodge accepts a request. Its rooms have been held since it was made.
 */
final class AcceptLodgingBookingAction
{
    /** @throws LodgingRefusedException on `booking` (not this lodge's) or `status` (not waiting for an answer any more) */
    public function handle(int $sellerId, int $bookingId): LodgingBooking
    {
        throw new LogicException('Lodging stage 2: not built yet.');
    }
}
