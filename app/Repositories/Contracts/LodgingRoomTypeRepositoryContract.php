<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\LodgingRoomType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** A lodge's room types. Every read is scoped to one store. */
interface LodgingRoomTypeRepositoryContract
{
    /** With `rooms_count`, for a list that shows and sorts by the number of rooms. */
    public function queryForSeller(int $sellerId): Builder;

    /** With `rooms_count`. */
    public function findForSeller(int $id, int $sellerId): ?LodgingRoomType;

    public function findByName(string $name, int $sellerId): ?LodgingRoomType;

    /** @return list<string> the stored photos of the type and of each of its rooms; none for one not saved yet */
    public function photoPaths(LodgingRoomType $type): array;

    /** @return Collection<int, LodgingRoomType> oldest first, switched-off ones too */
    public function allForSeller(int $sellerId): Collection;

    /** @return Collection<int, LodgingRoomType> the ones customers may book, oldest first */
    public function activeForSeller(int $sellerId): Collection;

    /** @return Collection<int, LodgingRoomType> as activeForSeller(), each with its rooms, whose photos stand for it */
    public function activeWithRooms(int $sellerId): Collection;

    /**
     * Which of these stores have saved their settings and have an active room type.
     *
     * @param  list<int>  $sellerIds
     * @return list<int>
     */
    public function sellersTakingBookings(array $sellerIds): array;
}
