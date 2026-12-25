<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Actions\Lodging\Data\PlaceLodgingBookingData;
use App\Exceptions\LodgingRefusedException;
use App\Models\LodgingBooking;
use LogicException;

/**
 * Books rooms of the type the customer chose, held while the booking waits for
 * its payment and then for the lodge to accept it. The lodge's first free rooms
 * by name are given. All the rooms asked for or none: fewer free is refused
 * under the store lock, before any payment. Every amount is read here.
 */
final class PlaceLodgingBookingAction
{
    /**
     * @return LodgingBooking always PendingPayment: open its payment next, by its reference
     *
     * @throws LodgingRefusedException on `check_in`, `check_out`, `guests`, `rooms` (none, or fewer left than asked: says how many),
     *                                 `room_type` (gone, switched off or full) or `payment` (online payment is off)
     */
    public function handle(PlaceLodgingBookingData $data): LodgingBooking
    {
        throw new LogicException('Lodging stage 2: not built yet.');
    }
}
