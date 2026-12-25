<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Lodging\Stay;
use App\Models\LodgingRoom;
use App\Repositories\Contracts\LodgingRoomRepositoryContract;
use App\Support\IstDate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class LodgingRoomRepository implements LodgingRoomRepositoryContract
{
    public function findForSeller(int $id, int $sellerId): ?LodgingRoom
    {
        return $this->query($sellerId)->whereKey($id)->with('roomType')->first();
    }

    public function allForSeller(int $sellerId): Collection
    {
        return $this->byName($this->query($sellerId));
    }

    public function ofType(int $roomTypeId, int $sellerId): Collection
    {
        return $this->byName($this->query($sellerId)->where('lodging_room_type_id', $roomTypeId));
    }

    public function freeForStay(int $sellerId, Stay $stay): Collection
    {
        return $this->byName($this->offered($sellerId)
            ->whereDoesntHave('bookings', fn (Builder $booking) => $booking->holding()->overlapping($stay))
            ->whereDoesntHave('walkIns', fn (Builder $walkIn) => $walkIn->overlapping($stay)));
    }

    public function offeredCount(int $sellerId): int
    {
        return $this->offered($sellerId)->count();
    }

    public function inUseOfType(int $roomTypeId, int $sellerId): Collection
    {
        return $this->byName($this->query($sellerId)->where('lodging_room_type_id', $roomTypeId)
            ->where(fn (Builder $any) => $any
                ->whereHas('bookings', fn (Builder $booking) => $booking->holding()->beforeCheckOut())
                ->orWhereHas('walkIns', fn (Builder $walkIn) => $walkIn->where('check_out', '>', IstDate::today()->format('Y-m-d')))));
    }

    private function query(int $sellerId): Builder
    {
        return LodgingRoom::query()->where('seller_id', $sellerId);
    }

    private function offered(int $sellerId): Builder
    {
        return $this->query($sellerId)->where('is_open', true)
            ->whereHas('roomType', fn (Builder $type) => $type->where('is_active', true));
    }

    /** @return Collection<int, LodgingRoom> */
    private function byName(Builder $query): Collection
    {
        return $query->get()->toBase()->sortBy(fn (LodgingRoom $room): string => $room->name, SORT_NATURAL | SORT_FLAG_CASE)->values();
    }
}
