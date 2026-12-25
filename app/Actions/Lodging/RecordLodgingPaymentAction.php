<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Models\LodgingBooking;
use LogicException;

/**
 * The online payment was captured, so the booking goes to the lodge to accept.
 * Called by ConfirmCheckoutPaymentAction only.
 */
final class RecordLodgingPaymentAction
{
    public function handle(LodgingBooking $booking): LodgingBooking
    {
        throw new LogicException('Lodging stage 2: not built yet.');
    }
}
