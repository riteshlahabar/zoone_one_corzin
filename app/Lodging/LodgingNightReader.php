<?php

declare(strict_types=1);

namespace App\Lodging;

use Carbon\CarbonImmutable;
use LogicException;

/** Reads one lodge's rooms, bookings and walk-ins of one night into a LodgingNight. */
final class LodgingNightReader
{
    public function on(int $sellerId, CarbonImmutable $night): LodgingNight
    {
        throw new LogicException('Lodging stage 2: not built yet.');
    }
}
