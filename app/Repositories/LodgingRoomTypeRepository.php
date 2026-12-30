<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\LodgingRoom;
use App\Models\LodgingRoomType;
use App\Models\LodgingSetting;
use App\Repositories\Contracts\LodgingRoomTypeRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class LodgingRoomTypeRepository implements LodgingRoomTypeRepositoryContract
{
    public function queryForSeller(int $sellerId): Builder
    {
        return LodgingRoomType::query()->where('seller_id', $sellerId)->withCount('rooms');
    }

    public function findForSeller(int $id, int $sellerId): ?LodgingRoomType
    {
        return $this->queryForSeller($sellerId)->whereKey($id)->first();
    }

    public function findByName(string $name, int $sellerId): ?LodgingRoomType
    {
        return LodgingRoomType::query()->where('seller_id', $sellerId)->where('name', $name)->first();
    }

    public function photoPaths(LodgingRoomType $type): array
    {
        return ! $type->exists ? [] : [
            ...($type->photos ?? []),
            ...$type->rooms()->whereNotNull('photos')->get(['id', 'photos'])->flatMap(fn (LodgingRoom $room): array => $room->photos ?? []),
        ];
    }

    public function allForSeller(int $sellerId): Collection
    {
        return LodgingRoomType::query()->where('seller_id', $sellerId)->orderBy('id')->get()->toBase();
    }

    public function activeForSeller(int $sellerId): Collection
    {
        return $this->active($sellerId)->get()->toBase();
    }

    public function activeWithRooms(int $sellerId): Collection
    {
        return $this->active($sellerId)->with('rooms')->get()->toBase();
    }

    public function sellersTakingBookings(array $sellerIds): array
    {
        return LodgingRoomType::query()
            ->whereIn('seller_id', $sellerIds)
            ->where('is_active', true)
            ->whereIn('seller_id', LodgingSetting::query()->select('seller_id'))
            ->distinct()
            ->pluck('seller_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    private function active(int $sellerId): Builder
    {
        return LodgingRoomType::query()->where('seller_id', $sellerId)->where('is_active', true)->orderBy('id');
    }
}
