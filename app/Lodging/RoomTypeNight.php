<?php

declare(strict_types=1);

namespace App\Lodging;

use App\Enums\LodgingBookingStatus;
use App\Enums\RoomNightState;
use App\Models\LodgingRoomType;
use Illuminate\Support\Collection;

/** One room type on one night, with all its rooms. */
final readonly class RoomTypeNight
{
    /** @param  Collection<int, RoomNight>  $rooms  by name as people count (2 before 10), closed ones too */
    public function __construct(
        public LodgingRoomType $type,
        public Collection $rooms,
    ) {}

    /** Rooms customers can still book for this night. */
    public function free(): int
    {
        return $this->rooms->filter(fn (RoomNight $night): bool => $night->state === RoomNightState::Free)->count();
    }

    /** Rooms held by a paid request the lodge still has to answer. */
    public function waiting(): int
    {
        return $this->rooms->filter(fn (RoomNight $night): bool => $night->booking?->current_status === LodgingBookingStatus::Requested)->count();
    }
}
