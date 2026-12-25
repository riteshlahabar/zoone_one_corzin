<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Actions\Lodging\Data\RoomTypeData;
use App\Exceptions\LodgingRefusedException;
use App\Exceptions\PictureRefusedException;
use App\Models\LodgingRoomType;
use LogicException;

/**
 * Adds or edits a room type of one lodge with its rooms and photos, all or
 * nothing. A room listed by id is renamed and keeps its bookings and walk-ins;
 * one no longer listed is removed. A new type is active.
 */
final class SaveRoomTypeAction
{
    public const MIN_PRICE_PAISE = 100;

    public const MAX_PRICE_PAISE = 99_999_999;

    public const MAX_GUESTS = 20;

    public const MAX_ROOMS = 100;

    public const MAX_PHOTOS = 8;

    /**
     * @param  ?int  $roomTypeId  null adds one
     *
     * @throws LodgingRefusedException on `room_type` (not this lodge's), `name`, `price`, `guests`, `photos`, `rooms` (none, too many,
     *                                 or one with a guest was left out) or `rooms.{index}` (that room's name is blank, too long or taken)
     * @throws PictureRefusedException a photo that cannot be used; its $upload is the file
     */
    public function handle(int $sellerId, RoomTypeData $data, ?int $roomTypeId = null): LodgingRoomType
    {
        throw new LogicException('Lodging stage 2: not built yet.');
    }
}
