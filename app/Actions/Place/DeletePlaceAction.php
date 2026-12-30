<?php

declare(strict_types=1);

namespace App\Actions\Place;

use App\Models\Place;
use App\Pictures\SmallCopy;
use App\Repositories\Contracts\OpenReviewRepositoryContract;
use App\Repositories\Contracts\TraderProductRepositoryContract;
use App\Support\PlacePhotoUrl;
use App\Trader\TraderOwner;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/** Deletes a nearby place with its photos and hours. Refused only when customers reviewed it. */
final class DeletePlaceAction
{
    public function __construct(
        private readonly OpenReviewRepositoryContract $reviews,
        private readonly TraderProductRepositoryContract $products,
    ) {}

    /** @throws RuntimeException worded for the admin */
    public function handle(Place $place): void
    {
        if ($this->reviews->placeHasReviews((int) $place->id)) {
            throw new RuntimeException("\"{$place->name}\" has customer reviews, so it cannot be deleted. Deactivate it instead.");
        }

        $paths = [
            $place->image_path,
            ...$place->photos()->pluck('path')->all(),
            ...$this->products->all(TraderOwner::place((int) $place->id))->pluck('photo_path')->all(),
        ];

        // Its photos, hours and a trader's products go with it (cascade).
        $place->delete();

        Storage::disk(PlacePhotoUrl::DISK)->delete(SmallCopy::with(array_filter($paths, PlacePhotoUrl::isSafe(...))));
    }
}
