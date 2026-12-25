<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Exceptions\LodgingRefusedException;
use App\Models\LodgingBooking;
use LogicException;

/**
 * The customer cancels, inside the lodge's window (LodgingCancelWindow). Frees
 * the rooms and refunds in full.
 */
final class CancelLodgingBookingAction
{
    /** @throws LodgingRefusedException on `booking` (not this customer's) or `cancel` (too late, with the limit, or over) */
    public function handle(int $customerId, int $bookingId): LodgingBooking
    {
        throw new LogicException('Lodging stage 2: not built yet.');
    }
}
