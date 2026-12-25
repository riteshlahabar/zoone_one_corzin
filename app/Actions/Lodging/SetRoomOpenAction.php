<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Exceptions\LodgingRefusedException;
use App\Models\LodgingRoom;
use LogicException;

/**
 * Opens a room to new bookings, or closes it. Bookings and walk-ins it has stay.
 */
final class SetRoomOpenAction
{
    /** @throws LodgingRefusedException on `room` (not this lodge's) */
    public function handle(int $sellerId, int $roomId, bool $open): LodgingRoom
    {
        throw new LogicException('Lodging stage 2: not built yet.');
    }
}
