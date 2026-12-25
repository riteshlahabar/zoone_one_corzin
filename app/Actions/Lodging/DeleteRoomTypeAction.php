<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Exceptions\DeleteBlockedException;
use App\Exceptions\LodgingRefusedException;
use LogicException;

/**
 * Deletes a room type that never had a booking and has no walk-in now or to
 * come, with its rooms and photos.
 */
final class DeleteRoomTypeAction
{
    /**
     * @throws DeleteBlockedException it has a booking or a walk-in; the message says to switch it off instead
     * @throws LodgingRefusedException on `room_type` (not this lodge's)
     */
    public function handle(int $sellerId, int $roomTypeId): void
    {
        throw new LogicException('Lodging stage 2: not built yet.');
    }
}
