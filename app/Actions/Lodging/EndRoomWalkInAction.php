<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Exceptions\LodgingRefusedException;
use LogicException;

/**
 * The walk-in guests left early: tonight and the nights after it are free
 * again, and the nights already spent stay as they were.
 */
final class EndRoomWalkInAction
{
    /** @throws LodgingRefusedException on `room` (not this lodge's walk-in, or it is over already) */
    public function handle(int $sellerId, int $walkInId): void
    {
        throw new LogicException('Lodging stage 2: not built yet.');
    }
}
