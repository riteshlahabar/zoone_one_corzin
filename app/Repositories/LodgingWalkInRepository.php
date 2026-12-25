<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Lodging\Stay;
use App\Models\LodgingWalkIn;
use App\Repositories\Contracts\LodgingWalkInRepositoryContract;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class LodgingWalkInRepository implements LodgingWalkInRepositoryContract
{
    public function findForSeller(int $id, int $sellerId): ?LodgingWalkIn
    {
        return LodgingWalkIn::query()->whereKey($id)
            ->whereHas('room', fn (Builder $room) => $room->where('seller_id', $sellerId))
            ->with('room')->first();
    }

    public function onNight(int $sellerId, CarbonImmutable $night): Collection
    {
        $day = $night->format('Y-m-d');

        return LodgingWalkIn::query()->where('check_in', '<=', $day)->where('check_out', '>', $day)
            ->whereHas('room', fn (Builder $room) => $room->where('seller_id', $sellerId))
            ->get()->toBase();
    }

    public function firstInRoom(int $roomId, Stay $stay): ?LodgingWalkIn
    {
        return LodgingWalkIn::query()->where('lodging_room_id', $roomId)->overlapping($stay)->orderBy('check_in')->first();
    }

    public function upcomingCountOnType(int $roomTypeId): int
    {
        return LodgingWalkIn::query()->where('check_out', '>', IstDate::today()->format('Y-m-d'))
            ->whereHas('room', fn (Builder $room) => $room->where('lodging_room_type_id', $roomTypeId))
            ->count();
    }
}
