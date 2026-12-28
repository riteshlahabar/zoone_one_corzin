<?php

declare(strict_types=1);

namespace App\Actions\Lodging;

use App\Actions\Catalog\StoreItemPhotosAction;
use App\Actions\Lodging\Data\RoomData;
use App\Actions\Lodging\Data\RoomTypeData;
use App\Exceptions\PictureRefusedException;
use App\Models\LodgingRoomType;
use App\Pictures\SmallCopy;
use App\Repositories\Contracts\LodgingRoomRepositoryContract;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Turns the photos chosen for a room type and for each of its rooms into
 * stored paths. No row is written. The type may keep or replace only its own
 * photos, and a room only that room's: any other path is dropped.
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
     * @throws PictureRefusedException a photo that cannot be used; no new file is left behind
     */
    public function handle(LodgingRoomType $type, RoomTypeData $data): RoomTypeData
    {
        $sellerId = (int) $type->seller_id;
        $current = $type->exists ? $this->rooms->ofType((int) $type->id, $sellerId)->keyBy('id') : collect();
        $written = [];

        $store = function (?array $chosen, array $known) use ($sellerId, &$written): ?array {
            if ($chosen === null) {
                return null;
            }

            $paths = $this->files->handle($sellerId, null, $chosen, $known);
            array_push($written, ...array_diff($paths, $known));

            return $paths;
        };

        try {
            return new RoomTypeData(
                name: $data->name,
                pricePerNightPaise: $data->pricePerNightPaise,
                maxGuests: $data->maxGuests,
                rooms: array_map(fn (RoomData $room): RoomData => new RoomData(
                    $room->name, $room->id, $store($room->photos, $current->get($room->id)->photos ?? []),
                ), $data->rooms),
                photos: $store($data->photos, $type->photos ?? []),
            );
        } catch (Throwable $e) {
            Storage::disk('public')->delete(SmallCopy::with($written));

            throw $e;
        }
    }
}
