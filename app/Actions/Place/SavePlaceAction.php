<?php

declare(strict_types=1);

namespace App\Actions\Place;

use App\Actions\Place\Data\PlaceData;
use App\Models\Place;
use App\Models\PlacePhoto;
use App\Models\PlaceWeeklyHour;
use App\Pictures\PicturePurpose;
use App\Pictures\PictureStore;
use App\Pictures\SmallCopy;
use App\Support\PlacePhotoUrl;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Create or edit a nearby place: its fields, weekly hours, main photo and
 * more photos, all or nothing.
 *
 * Photos are reduced and stored by PictureStore under `places/` with a random
 * name. A replaced or removed file is deleted once the save is final. Only
 * this place's own photo rows can be removed. A place without a main photo
 * (an imported one) is kept inactive.
 */
final class SavePlaceAction
{
    /** More photos, beside the main one. */
    public const MAX_PHOTOS = 8;

    public function __construct(private readonly PictureStore $pictures) {}

    /**
     * @param  list<UploadedFile>  $newPhotos
     * @param  list<int>  $removePhotoIds
     */
    public function handle(PlaceData $data, ?Place $place = null, ?UploadedFile $mainPhoto = null, array $newPhotos = [], array $removePhotoIds = []): Place
    {
        $place ??= new Place;
        $disk = Storage::disk(PlacePhotoUrl::DISK);
        $removed = $place->exists ? $place->photos()->whereKey($removePhotoIds)->pluck('path', 'id')->all() : [];

        if (($place->exists ? $place->photos()->count() : 0) - count($removed) + count($newPhotos) > self::MAX_PHOTOS) {
            throw new RuntimeException('A place can have at most '.self::MAX_PHOTOS.' more photos.');
        }

        $written = [];

        try {
            $main = $mainPhoto === null ? null : $written[] = $this->store($mainPhoto);
            $more = [];

            foreach ($newPhotos as $photo) {
                $more[] = $written[] = $this->store($photo);
            }

            // An import saves many places at once and may still undo this one.
            DB::afterRollBack(fn () => $disk->delete(SmallCopy::with($written)));

            $old = DB::transaction(function () use ($place, $data, $main, $more, $removed): array {
                $old = array_values($removed);
                $place->fill($data->attributes);

                if ($main !== null) {
                    $old[] = $place->image_path;
                    $place->image_path = $main;
                }

                $place->is_active = $place->is_active && filled($place->image_path);
                $place->save();

                PlacePhoto::query()->where('place_id', $place->id)->whereKey(array_keys($removed))->delete();
                $place->photos()->createMany(array_map(fn (string $path): array => ['path' => $path], $more));
                PlaceWeeklyHour::query()->where('place_id', $place->id)->delete();
                $place->weeklyHours()->createMany($data->hours);

                return $old;
            });
        } catch (Throwable $e) {
            $disk->delete(SmallCopy::with($written));

            throw $e;
        }

        DB::afterCommit(fn () => $disk->delete(SmallCopy::with(array_filter($old, PlacePhotoUrl::isSafe(...)))));

        return $place->unsetRelations();
    }

    private function store(UploadedFile $photo): string
    {
        return $this->pictures->store($photo, PicturePurpose::ItemPhoto, PlacePhotoUrl::DISK, PlacePhotoUrl::DIR);
    }
}
