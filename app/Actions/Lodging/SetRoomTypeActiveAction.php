<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Exceptions\LodgingRefusedException;
use App\Models\LodgingRoomType;
use LogicException;

/**
 * Offers a room type to new bookings, or stops offering it. Bookings it has stay.
 */
final class SetRoomTypeActiveAction
{
    /** @throws LodgingRefusedException on `room_type` (not this lodge's) */
    public function handle(int $sellerId, int $roomTypeId, bool $active): LodgingRoomType
    {
        throw new LogicException('Lodging stage 2: not built yet.');
    }
}
