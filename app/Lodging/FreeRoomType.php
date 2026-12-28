<?php

declare(strict_types=1);

namespace App\Lodging;

use App\Models\LodgingRoom;
use App\Models\LodgingRoomType;
use App\Support\Money;
use Illuminate\Support\Collection;

/** One room type a customer can book, with the rooms that are free for the stay. */
final readonly class FreeRoomType
{
    /** How many are free on every night of the stay. */
    public int $free;

    /**
     * @param  int  $rooms  how many the customer asked for
     * @param  Collection<int, LodgingRoom>  $available  the ones free on every night of the stay, by name
     */
    public function __construct(
        public LodgingRoomType $type,
        public Stay $stay,
        public int $rooms,
        public Collection $available,
    ) {
        $this->free = $available->count();
    }

    /** As many are free as the customer asked for. */
    public function isEnough(): bool
    {
        return $this->free >= $this->rooms;
    }

    /** Rooms x nights x price per night. */
    public function total(): Money
    {
        return $this->type->pricePerNight()->multiply($this->stay->nights() * $this->rooms);
    }
}
