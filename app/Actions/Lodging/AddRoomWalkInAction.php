<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Actions\Lodging\Concerns\LocksTheLodge;
use App\Exceptions\LodgingRefusedException;
use App\Lodging\Stay;
use App\Models\LodgingRoom;
use App\Models\LodgingWalkIn;
use App\Repositories\Contracts\LodgingBookingRepositoryContract;
use App\Repositories\Contracts\LodgingRoomRepositoryContract;
use App\Repositories\Contracts\LodgingWalkInRepositoryContract;
use App\Repositories\Contracts\SellerHolidayRepositoryContract;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Guests without a booking take a room for a number of nights, from tonight or
 * a later date. All the nights must be free; checked under the store lock an
 * online booking takes, so the two cannot get one room at once.
 */
final class AddRoomWalkInAction
{
    use LocksTheLodge;

    public function __construct(
        private readonly LodgingRoomRepositoryContract $rooms,
        private readonly LodgingBookingRepositoryContract $bookings,
        private readonly LodgingWalkInRepositoryContract $walkIns,
        private readonly SellerHolidayRepositoryContract $holidays,
    ) {}

    /** @throws LodgingRefusedException on `from` (before today), `nights` (not 1 to Stay::MAX_NIGHTS) or `room` (not this lodge's, closed, a store holiday, or taken: names the first date that clashes) */
    public function handle(int $sellerId, int $roomId, CarbonImmutable $from, int $nights): LodgingWalkIn
    {
        $stay = $this->stay($from, $nights);

        return DB::transaction(function () use ($sellerId, $roomId, $stay): LodgingWalkIn {
            $this->lockStore($sellerId);
            $room = $this->rooms->findForSeller($roomId, $sellerId)
                ?? throw new LodgingRefusedException('This room no longer exists.', 'room');
            $this->assertOpen($sellerId, $room, $stay);
            $this->assertFree($room, $stay);

            return LodgingWalkIn::query()->create([
                'lodging_room_id' => $room->id,
                'check_in' => $stay->firstDay(),
                'check_out' => $stay->lastDay(),
            ]);
        });
    }

    private function stay(CarbonImmutable $from, int $nights): Stay
    {
        $from = $from->setTimezone(IstDate::TIMEZONE)->startOfDay();

        if ($from < IstDate::today()) {
            throw new LodgingRefusedException('Choose today or a later date.', 'from');
        }

        if ($nights < 1 || $nights > Stay::MAX_NIGHTS) {
            throw new LodgingRefusedException('Enter the number of nights, from 1 to '.Stay::MAX_NIGHTS.'.', 'nights');
        }

        return Stay::of($from, $from->addDays($nights));
    }

    private function assertOpen(int $sellerId, LodgingRoom $room, Stay $stay): void
    {
        if (! $room->is_open) {
            throw new LodgingRefusedException("{$room->title()} is closed. Open it first.", 'room');
        }

        if (! $room->roomType->is_active) {
            throw new LodgingRefusedException("{$room->roomType->name} is switched off. Switch it on first.", 'room');
        }

        $holiday = $this->holidays->firstBetween($sellerId, $stay->checkIn, $stay->checkOut);

        if ($holiday !== null) {
            throw new LodgingRefusedException('Your store is closed on '.IstDate::date($holiday->closed_on).' (store holiday).', 'room');
        }
    }

    /** A night both have is named: the later of the two arrivals is the first one. */
    private function assertFree(LodgingRoom $room, Stay $stay): void
    {
        $booking = $this->bookings->firstInRoom((int) $room->id, $stay);
        $walkIn = $this->walkIns->firstInRoom((int) $room->id, $stay);

        $first = collect([
            ['from' => $booking?->check_in, 'why' => 'is already booked'],
            ['from' => $walkIn?->check_in, 'why' => 'already has a walk-in'],
        ])->whereNotNull('from')->sortBy('from')->first();

        if ($first !== null) {
            throw new LodgingRefusedException("{$room->title()} {$first['why']} on ".IstDate::date(max($first['from'], $stay->checkIn)).'.', 'room');
        }
    }
}
