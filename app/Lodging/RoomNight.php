<?php

declare(strict_types=1);

namespace App\Lodging;

use App\Enums\RoomNightState;
use App\Models\LodgingBooking;
use App\Models\LodgingRoom;
use App\Models\LodgingWalkIn;

/** One room on one night, and who holds it. */
final readonly class RoomNight
{
    /**
     * @param  ?LodgingBooking  $booking  set when Booked, but null while that booking is not paid yet: it is not the lodge's to see
     * @param  ?LodgingWalkIn  $walkIn  set when WalkIn
     */
    public function __construct(
        public LodgingRoom $room,
        public RoomNightState $state,
        public ?LodgingBooking $booking = null,
        public ?LodgingWalkIn $walkIn = null,
    ) {}
}
