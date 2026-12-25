<?php

declare(strict_types=1);

namespace App\Lodging;

use App\Enums\LodgingBookingStatus;
use App\Enums\RoomNightState;
use App\Models\LodgingBooking;
use App\Models\LodgingBookingRoom;
use App\Models\LodgingRoom;
use App\Models\LodgingRoomType;
use App\Models\LodgingWalkIn;
use App\Repositories\Contracts\LodgingBookingRepositoryContract;
use App\Repositories\Contracts\LodgingRoomRepositoryContract;
use App\Repositories\Contracts\LodgingRoomTypeRepositoryContract;
use App\Repositories\Contracts\LodgingWalkInRepositoryContract;
use App\Repositories\Contracts\SellerHolidayRepositoryContract;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Reads one lodge's rooms, bookings and walk-ins of one night into a LodgingNight. */
final class LodgingNightReader
{
    public function __construct(
        private readonly LodgingRoomTypeRepositoryContract $types,
        private readonly LodgingRoomRepositoryContract $rooms,
        private readonly LodgingBookingRepositoryContract $bookings,
        private readonly LodgingWalkInRepositoryContract $walkIns,
        private readonly SellerHolidayRepositoryContract $holidays,
    ) {}

    public function on(int $sellerId, CarbonImmutable $night): LodgingNight
    {
        $night = $night->setTimezone(IstDate::TIMEZONE)->startOfDay();
        $rooms = $this->rooms->allForSeller($sellerId)->groupBy('lodging_room_type_id');
        $booked = $this->bookedRooms($sellerId, $night);
        $walkIns = $this->walkIns->onNight($sellerId, $night)->keyBy('lodging_room_id');
        $closedDate = $this->holidays->firstBetween($sellerId, $night, $night->addDay()) !== null;

        $types = $this->types->allForSeller($sellerId)->map(fn (LodgingRoomType $type): RoomTypeNight => new RoomTypeNight(
            $type,
            $rooms->get($type->id, collect())->map(fn (LodgingRoom $room): RoomNight => $this->read(
                $room, $booked->get($room->id), $walkIns->get($room->id), $room->is_open && $type->is_active && ! $closedDate,
            )),
        ));

        return new LodgingNight($night, $types, $closedDate);
    }

    private function read(LodgingRoom $room, ?LodgingBooking $booking, ?LodgingWalkIn $walkIn, bool $offered): RoomNight
    {
        return match (true) {
            $booking !== null => new RoomNight($room, RoomNightState::Booked, booking: $booking->status === LodgingBookingStatus::PendingPayment ? null : $booking),
            $walkIn !== null => new RoomNight($room, RoomNightState::WalkIn, walkIn: $walkIn),
            default => new RoomNight($room, $offered ? RoomNightState::Free : RoomNightState::Closed),
        };
    }

    /** @return Collection<int, LodgingBooking> room id => the booking that holds it */
    private function bookedRooms(int $sellerId, CarbonImmutable $night): Collection
    {
        $held = collect();

        foreach ($this->bookings->holdingOnNight($sellerId, $night) as $booking) {
            $booking->rooms->each(fn (LodgingBookingRoom $room) => $held->put($room->lodging_room_id, $booking));
        }

        return $held;
    }
}
