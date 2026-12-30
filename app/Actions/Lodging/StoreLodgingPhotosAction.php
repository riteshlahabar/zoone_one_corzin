<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Actions\Catalog\StoreItemPhotosAction;
use App\Actions\Lodging\Data\RoomData;
use App\Actions\Lodging\Data\RoomTypeData;
use App\Exceptions\LodgingRefusedException;
use App\Exceptions\PictureRefusedException;
use App\Models\LodgingRoomType;
use App\Pictures\SmallCopy;
use App\Repositories\Contracts\LodgingRoomRepositoryContract;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Turns the photos chosen for each room of a room type into stored paths. No
 * row is written. A room may keep or replace only its own photos: any other
 * path is dropped.
 */
final class StoreLodgingPhotosAction
{
    public function __construct(
        private readonly LodgingRoomRepositoryContract $rooms,
        private readonly StoreItemPhotosAction $files,
    ) {}

    /**
     * @param  LodgingRoomType  $type  as it is now, or a new one of the lodge
     * @return RoomTypeData the same, with a stored path for every photo
     *
     * @throws LodgingRefusedException on `rooms.{index}.photos`: none of the paths it named are its own
     * @throws PictureRefusedException a photo that cannot be used; no new file is left behind
     */
    public function handle(LodgingRoomType $type, RoomTypeData $data): RoomTypeData
    {
        $sellerId = (int) $type->seller_id;
        $current = $type->exists ? $this->rooms->ofType((int) $type->id, $sellerId)->keyBy('id') : collect();
        $written = [];

        $store = function (RoomData $room, int $i) use ($sellerId, $current, &$written): ?array {
            if ($room->photos === null) {
                return null;
            }

            $known = $current->get($room->id)->photos ?? [];
            $paths = $this->files->handle($sellerId, null, $room->photos, $known);
            array_push($written, ...array_diff($paths, $known));

            return $paths !== [] ? $paths : throw new LodgingRefusedException(SaveRoomTypeAction::NO_PHOTO, "rooms.{$i}.photos");
        };

        try {
            return new RoomTypeData(
                name: $data->name,
                pricePerNightPaise: $data->pricePerNightPaise,
                maxGuests: $data->maxGuests,
                rooms: array_map(fn (RoomData $room, int $i): RoomData => new RoomData($room->name, $room->id, $store($room, $i)),
                    $data->rooms, array_keys($data->rooms)),
                facilities: $data->facilities,
            );
        } catch (Throwable $e) {
            Storage::disk('public')->delete(SmallCopy::with($written));

            throw $e;
        }
    }
}
