<?php

declare(strict_types=1);

namespace App\Lodging;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Every room of a lodge on one night, as LodgingNightReader read them. */
final readonly class LodgingNight
{
    /**
     * @param  CarbonImmutable  $night  the date it starts on, midnight IST
     * @param  Collection<int, RoomTypeNight>  $types  oldest first, inactive ones too
     * @param  bool  $closedDate  a store holiday: a room nobody holds is Closed, whatever its own switch says
     */
    public function __construct(
        public CarbonImmutable $night,
        public Collection $types,
        public bool $closedDate = false,
    ) {}

    /** The room, or null when it is not one of this lodge's. */
    public function room(int $roomId): ?RoomNight
    {
        return $this->types->flatMap(fn (RoomTypeNight $type): Collection => $type->rooms)
            ->first(fn (RoomNight $night): bool => (int) $night->room->id === $roomId);
    }
}
