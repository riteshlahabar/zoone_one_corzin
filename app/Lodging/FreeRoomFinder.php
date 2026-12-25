<?php

declare(strict_types=1);

namespace App\Lodging;

use App\Exceptions\LodgingRefusedException;
use App\Models\LodgingRoomType;
use App\Repositories\Contracts\LodgingRoomRepositoryContract;
use App\Repositories\Contracts\LodgingRoomTypeRepositoryContract;
use App\Repositories\Contracts\SellerHolidayRepositoryContract;
use App\Support\IstDate;
use Illuminate\Support\Collection;

/**
 * What a customer can still book at a lodge for a stay. The search page and
 * the review page show it and PlaceLodgingBookingAction books by it, so all
 * follow one rule. The action asks again under the lock on the store.
 *
 * Today can be booked until the end of the day: the check-in time is the
 * earliest arrival. A store holiday takes no guests for that night, as it
 * takes no table bookings.
 */
final class FreeRoomFinder
{
    public function __construct(
        private readonly LodgingRoomTypeRepositoryContract $types,
        private readonly LodgingRoomRepositoryContract $rooms,
        private readonly SellerHolidayRepositoryContract $holidays,
    ) {}

    /**
     * Active types with this many rooms free on every night, that together take the guests, oldest first.
     *
     * @return Collection<int, FreeRoomType> empty when nothing is free
     *
     * @throws LodgingRefusedException on `check_in` (a night is a store holiday), `rooms` (none), or `guests` (none, or more than fit)
     */
    public function forStay(int $sellerId, Stay $stay, int $guests, int $rooms): Collection
    {
        $types = $this->types->activeForSeller($sellerId);
        $this->assertAsked($sellerId, $stay, $guests, $rooms, (int) $types->max('max_guests'));
        $free = $this->rooms->freeForStay($sellerId, $stay)->countBy('lodging_room_type_id');

        return $types
            ->filter(fn (LodgingRoomType $type): bool => $guests <= $rooms * $type->max_guests)
            ->map(fn (LodgingRoomType $type): FreeRoomType => new FreeRoomType($type, $stay, $rooms, (int) $free->get($type->id)))
            ->filter(fn (FreeRoomType $found): bool => $found->free >= $rooms)
            ->values();
    }

    /**
     * The one type the customer picked, looked up among the lodge's own; null once it is not free for the stay any more.
     *
     * @throws LodgingRefusedException as forStay()
     */
    public function ofType(int $sellerId, int $roomTypeId, Stay $stay, int $guests, int $rooms): ?FreeRoomType
    {
        $type = $this->types->findForSeller($roomTypeId, $sellerId);

        if ($type === null || ! $type->is_active) {
            return null;
        }

        $this->assertAsked($sellerId, $stay, $guests, $rooms, $type->max_guests);
        $free = $this->rooms->freeForStay($sellerId, $stay)->where('lodging_room_type_id', $type->id)->count();

        return $free >= $rooms ? new FreeRoomType($type, $stay, $rooms, $free) : null;
    }

    /** @param  int  $perRoom  the most guests one room takes; 0 when there is no room type */
    private function assertAsked(int $sellerId, Stay $stay, int $guests, int $rooms, int $perRoom): void
    {
        if ($rooms < 1) {
            throw new LodgingRefusedException('Choose at least 1 room.', 'rooms');
        }

        if ($guests < 1) {
            throw new LodgingRefusedException('Enter the number of guests.', 'guests');
        }

        $fit = $rooms * $perRoom;

        if ($perRoom > 0 && $guests > $fit) {
            throw new LodgingRefusedException(
                "{$rooms} ".str('room')->plural($rooms)." here can take {$fit} ".str('guest')->plural($fit).' at most. Choose more rooms or fewer guests.', 'guests',
            );
        }

        $holiday = $this->holidays->firstBetween($sellerId, $stay->checkIn, $stay->checkOut);

        if ($holiday !== null) {
            throw new LodgingRefusedException('The lodge takes no guests for the night of '.IstDate::date($holiday->closed_on).'. Please choose other dates.', 'check_in');
        }
    }
}
