<?php

declare(strict_types=1);

namespace App\Lodging;

use App\Models\LodgingRoom;
use Illuminate\Support\Collection;

/** The rooms a customer picked for a stay, checked by RoomPicker: all of one type, all free, as many as asked for. */
final readonly class PickedRooms
{
    /** @param  Collection<int, LodgingRoom>  $rooms  by name */
    public function __construct(
        public FreeRoomType $found,
        public Collection $rooms,
    ) {}
}
