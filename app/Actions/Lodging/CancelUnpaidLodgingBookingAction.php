<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Models\LodgingBooking;
use LogicException;

/**
 * Answer 7: a booking still unpaid after the payment window is cancelled and
 * its rooms freed. Called by CancelUnpaidAction only.
 */
final class CancelUnpaidLodgingBookingAction
{
    public function handle(LodgingBooking $booking, string $reason): LodgingBooking
    {
        throw new LogicException('Lodging stage 2: not built yet.');
    }
}
