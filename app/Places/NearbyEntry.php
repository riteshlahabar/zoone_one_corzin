<?php

declare(strict_types=1);

namespace App\Places;

use App\Enums\BusinessType;
use App\Models\Place;
use App\Support\DistanceLabel;
use App\Support\NearbyPlace;
use App\Support\PlacePhotoUrl;

/**
 * One card of the mixed nearby list: a place the admin added, or an approved
 * store. Its texts were typed by people, so views echo them with `{{ }}`.
 */
final class NearbyEntry
{
    /**
     * @param  list<int>  $categoryIds  its marketplace categories, the main one first
     * @param  ?bool  $openNow  null when the hours are not known
     * @param  bool  $isRough  its pin is only the middle of its pincode (App\Support\ShopPin)
     * @param  ?BusinessType  $type  that of its main category, for the page it opens (TypePages)
     */
    private function __construct(
        public readonly int $id,
        public readonly bool $isStore,
        public readonly string $name,
        public readonly string $categoryLabel,
        public readonly array $categoryIds,
        public readonly string $imageUrl,
        public readonly ?bool $openNow,
        public readonly string $city,
        public readonly string $pincode,
        public readonly ?float $lat,
        public readonly ?float $lng,
        public readonly ?float $distanceKm,
        public readonly string $directionsUrl,
        private readonly bool $isRough = false,
        public readonly ?BusinessType $type = null,
    ) {}

    public static function fromPlace(Place $place, ?float $distanceKm): self
    {
        return new self(
            (int) $place->id, false, $place->name, $place->categoryLabel(), [(int) $place->category_id],
            PlacePhotoUrl::smallOrPlaceholder($place->image_path), $place->isOpenNow(), $place->city, $place->pincode,
            $place->lat, $place->lng, $distanceKm, GoogleMapsLinks::directions($place->lat, $place->lng),
            type: $place->category?->businessType(),
        );
    }

    public static function fromStore(NearbyPlace $row): self
    {
        $store = $row->store;
        $placed = $store->hasLocation();
        // Loaded for the lists that match on them; never fetched one store at a time.
        $extra = $store->relationLoaded('extraCategories') ? $store->extraCategories->modelKeys() : [];

        return new self(
            (int) $store->id, true, $store->store_name, $store->category?->name ?? 'Store', array_values(array_map(intval(...), array_filter([$store->category_id, ...$extra]))),
            $store->smallCoverUrl() ?? asset(PlacePhotoUrl::PLACEHOLDER), $store->isOpenNow(), (string) $store->city, (string) $store->pincode,
            $placed ? (float) $store->lat : null, $placed ? (float) $store->lng : null, $row->distanceKm, $row->directionsUrl(), $row->isRough, $store->businessType(),
        );
    }

    /** A place and a store can share an id, so the kind is part of the key. */
    public function key(): string
    {
        return ($this->isStore ? 'store-' : 'place-').$this->id;
    }

    public function distanceLabel(): ?string
    {
        return DistanceLabel::for($this->distanceKm, $this->isRough);
    }
}
