<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Lodging\Stay;
use App\Models\LodgingWalkIn;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Rooms taken by guests without a booking. Every read is scoped to one store. */
interface LodgingWalkInRepositoryContract
{
    /** With its room. */
    public function findForSeller(int $id, int $sellerId): ?LodgingWalkIn;

    /** @return Collection<int, LodgingWalkIn> */
    public function onNight(int $sellerId, CarbonImmutable $night): Collection;

    /** The first one that has a night of the stay in this room. */
    public function firstInRoom(int $roomId, Stay $stay): ?LodgingWalkIn;

    /** Current and coming ones in the rooms of this type. */
    public function upcomingCountOnType(int $roomTypeId): int;
}
