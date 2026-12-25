<?php

declare(strict_types=1);

namespace App\Lodging;

use App\Models\LodgingRoomType;
use App\Support\Money;

/** One room type a customer can book for a stay, in as many rooms as asked for. */
final readonly class FreeRoomType
{
    /**
     * @param  int  $rooms  how many the customer asked for
     * @param  int  $free  how many are free on every night of the stay; never fewer than $rooms
     */
    public function __construct(
        public LodgingRoomType $type,
        public Stay $stay,
        public int $rooms,
        public int $free,
    ) {}

    /** Rooms x nights x price per night. */
    public function total(): Money
    {
        return $this->type->pricePerNight()->multiply($this->stay->nights() * $this->rooms);
    }
}
