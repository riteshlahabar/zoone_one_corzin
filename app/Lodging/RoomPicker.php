<?php

declare(strict_types=1);

namespace App\Lodging;

use App\Exceptions\LodgingRefusedException;
use App\Models\LodgingRoomType;
use App\Repositories\Contracts\LodgingRoomRepositoryContract;

/**
 * Turns the room ids a customer sends into rooms they can book, or says what
 * is wrong with them. The review page and PlaceLodgingBookingAction both ask
 * it; the action does so under the lock on the store.
 */
final class RoomPicker
{
    public function __construct(
        private readonly FreeRoomFinder $finder,
        private readonly LodgingRoomRepositoryContract $rooms,
    ) {}

    /**
     * @param  int  $rooms  how many the customer asked for
     * @param  list<int>  $roomIds  the ones picked; an id is trusted only once it is found among the free rooms of the type
     *
     * @throws LodgingRefusedException on `room_type` (it cannot be booked, or a picked room is not available any more), `rooms` (fewer
     *                                 available than asked for), `picked` (not as many as asked for, one twice, or another type's),
     *                                 or as FreeRoomFinder::ofType()
     */
    public function pick(int $sellerId, int $roomTypeId, Stay $stay, int $guests, int $rooms, array $roomIds): PickedRooms
    {
        $found = $this->finder->ofType($sellerId, $roomTypeId, $stay, $guests, $rooms)
            ?? throw new LodgingRefusedException('This room type cannot be booked any more. Nothing was paid. Please choose another.', 'room_type');
        $gone = array_values(array_diff($roomIds, $found->available->pluck('id')->all()));

        if ($gone !== []) {
            throw $this->notAvailable($sellerId, $gone[0], $found->type);
        }

        if (! $found->isEnough()) {
            throw new LodgingRefusedException('Only '.$found->free.' '.str('room')->plural($found->free).' of this type '.($found->free === 1 ? 'is' : 'are')
                .' available for these dates. Nothing was paid. Please choose fewer rooms or other dates.', 'rooms');
        }

        $this->assertCount($roomIds, $rooms);

        return new PickedRooms($found, $found->available->whereIn('id', $roomIds)->values());
    }

    /** Names the room only when it is one of the type the customer is looking at. */
    private function notAvailable(int $sellerId, int $roomId, LodgingRoomType $type): LodgingRefusedException
    {
        $room = $this->rooms->findForSeller($roomId, $sellerId);

        return match (true) {
            $room === null => new LodgingRefusedException('A room you picked is not available any more. Nothing was paid. Please pick another room.', 'room_type'),
            $room->lodging_room_type_id !== (int) $type->id => new LodgingRefusedException("A room you picked is of another room type. Please pick rooms under {$type->name}.", 'picked'),
            default => new LodgingRefusedException("{$room->title()} is not available for these dates any more. Nothing was paid. Please pick another room or other dates.", 'room_type'),
        };
    }

    /** @param  list<int>  $roomIds */
    private function assertCount(array $roomIds, int $rooms): void
    {
        $picked = count($roomIds);

        $refusal = match (true) {
            count(array_unique($roomIds)) < $picked => 'The same room is picked twice. Please pick '.$rooms.' different '.str('room')->plural($rooms).'.',
            $picked === $rooms => null,
            $picked === 0 => 'Please pick '.$rooms.' '.str('room')->plural($rooms).' to go on.',
            $picked < $rooms => 'Please pick '.($rooms - $picked).' more '.str('room')->plural($rooms - $picked).' to go on.',
            default => 'Please pick only '.$rooms.' '.str('room')->plural($rooms).'.',
        };

        if ($refusal !== null) {
            throw new LodgingRefusedException($refusal, 'picked');
        }
    }
}
