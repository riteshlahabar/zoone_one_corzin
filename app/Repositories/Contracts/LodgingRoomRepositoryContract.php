<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Lodging\Stay;
use App\Models\LodgingRoom;
use Illuminate\Support\Collection;

/** The rooms of a lodge. Every read is scoped to one store; lists go by name as people count (2 before 10). */
interface LodgingRoomRepositoryContract
{
    /** With its room type. */
    public function findForSeller(int $id, int $sellerId): ?LodgingRoom;

    /** @return Collection<int, LodgingRoom> closed ones too */
    public function allForSeller(int $sellerId): Collection;

    /** @return Collection<int, LodgingRoom> the rooms of one type, closed ones too: what its form is filled with */
    public function ofType(int $roomTypeId, int $sellerId): Collection;

    /**
     * Rooms free on every night of the stay: open, of an active type, and
     * with no booking that holds them and no walk-in on any of its nights.
     *
     * @return Collection<int, LodgingRoom>
     */
    public function freeForStay(int $sellerId, Stay $stay): Collection;

    /** How many rooms it offers: open ones of active types. */
    public function offeredCount(int $sellerId): int;

    /** @return Collection<int, LodgingRoom> the rooms of one type with a current or coming booking or walk-in: they cannot be removed */
    public function inUseOfType(int $roomTypeId, int $sellerId): Collection;
}
