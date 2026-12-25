<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Exceptions\LodgingRefusedException;
use App\Models\LodgingWalkIn;
use Carbon\CarbonImmutable;
use LogicException;

/**
 * Guests without a booking take a room for a number of nights, from tonight or
 * a later date. All the nights must be free; checked under the store lock an
 * online booking takes, so the two cannot get one room at once.
 */
final class AddRoomWalkInAction
{
    /** @throws LodgingRefusedException on `from` (before today), `nights` (not 1 to Stay::MAX_NIGHTS) or `room` (not this lodge's, closed, or taken: names the first date that clashes) */
    public function handle(int $sellerId, int $roomId, CarbonImmutable $from, int $nights): LodgingWalkIn
    {
        throw new LogicException('Lodging stage 2: not built yet.');
    }
}
