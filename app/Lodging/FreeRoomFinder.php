<?php

declare(strict_types=1);

namespace App\Lodging;

use App\Exceptions\LodgingRefusedException;
use Illuminate\Support\Collection;
use LogicException;

/**
 * What a customer can still book at a lodge for a stay. The search page and
 * the review page show it and PlaceLodgingBookingAction books by it, so all
 * follow one rule. The action asks again under the lock on the store.
 */
final class FreeRoomFinder
{
    /**
     * Active types with this many rooms free on every night, that together take the guests, oldest first.
     *
     * @return Collection<int, FreeRoomType> empty when nothing is free
     *
     * @throws LodgingRefusedException on `check_in` (check-in time has passed), `rooms` (none), or `guests` (none, or more than fit)
     */
    public function forStay(int $sellerId, Stay $stay, int $guests, int $rooms): Collection
    {
        throw new LogicException('Lodging stage 2: not built yet.');
    }

    /**
     * The one type the customer picked, looked up among the lodge's own; null once it is not free for the stay any more.
     *
     * @throws LodgingRefusedException as forStay()
     */
    public function ofType(int $sellerId, int $roomTypeId, Stay $stay, int $guests, int $rooms): ?FreeRoomType
    {
        throw new LogicException('Lodging stage 2: not built yet.');
    }
}
