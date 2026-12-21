<?php

declare(strict_types=1);

namespace App\Actions\Place;

use App\Models\Place;
use App\Pictures\SmallCopy;
use App\Support\PlacePhotoUrl;
use Illuminate\Support\Facades\Storage;

/** Deletes a nearby place with its photos and hours. Nothing else refers to a place, so it is never refused. */
final class DeletePlaceAction
{
    public function handle(Place $place): void
    {
        $paths = [$place->image_path, ...$place->photos()->pluck('path')->all()];

        // Its photo and hours rows go with it (cascade).
        $place->delete();

        Storage::disk(PlacePhotoUrl::DISK)->delete(SmallCopy::with(array_filter($paths, PlacePhotoUrl::isSafe(...))));
    }
}
