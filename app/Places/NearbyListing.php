<?php

declare(strict_types=1);

namespace App\Places;

use App\Models\Category;
use App\Models\Place;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\NearbyPlaceRepositoryContract;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Repositories\Contracts\PlaceRepositoryContract;
use App\Serviceability\AroundPincode;
use App\Support\NearbyPlace;
use App\Support\Pincode;
use Illuminate\Support\Collection;

/**
 * What is near a pincode: the admin's active places and the approved stores,
 * of every marketplace category or of one. The pincode's own come first, then
 * the nearest.
 */
final class NearbyListing
{
    public const DEFAULT_KM = 5;

    public function __construct(
        private readonly PlaceRepositoryContract $places,
        private readonly NearbyPlaceRepositoryContract $stores,
        private readonly PincodeRepositoryContract $pincodes,
        private readonly CatalogRepositoryContract $catalog,
    ) {}

    /**
     * The active marketplace categories with a place or a store near the
     * pincode, or anywhere while none is chosen, in the admin's order.
     *
     * @param  ?int  $keep  an active category to list even when it has nothing here
     * @return Collection<int, Category>
     */
    public function categories(?string $pincode, int $km = self::DEFAULT_KM, ?int $keep = null): Collection
    {
        $around = Pincode::isValid((string) $pincode) ? $this->area((string) $pincode, $km) : null;
        $ids = [...$this->places->categoryIds($around), ...$this->stores->categoryIds($around), ...($keep === null ? [] : [$keep])];

        return $this->catalog->marketplaceCategoryQuery()->active()->whereKey(array_unique($ids))->ordered()->get()->toBase();
    }

    /** @return Collection<int, NearbyEntry> empty without a valid pincode */
    public function near(?string $pincode, ?int $categoryId = null, int $km = self::DEFAULT_KM, string $search = '', bool $openNow = false): Collection
    {
        if (! Pincode::isValid((string) $pincode)) {
            return new Collection;
        }

        $around = $this->area((string) $pincode, $km);

        $stores = $this->stores->around($around, ['search' => $search, 'open_now' => $openNow, 'category_id' => $categoryId])
            ->map(fn (NearbyPlace $row): NearbyEntry => NearbyEntry::fromStore($row));

        return $this->places->around($around, $categoryId, $search)
            ->map(fn (Place $p): NearbyEntry => NearbyEntry::fromPlace($p, $around->distanceTo($p->lat, $p->lng)))
            ->when($openNow, fn (Collection $open) => $open->filter(fn (NearbyEntry $e): bool => $e->openNow === true))
            ->concat($stores)
            ->sort(fn (NearbyEntry $a, NearbyEntry $b): int => $around->rank($a->pincode, $a->distanceKm, $a->name)
                <=> $around->rank($b->pincode, $b->distanceKm, $b->name))
            ->values();
    }

    /**
     * Others near the customer, or near the place itself when no pincode is
     * chosen; the same category first.
     *
     * @return Collection<int, NearbyEntry>
     */
    public function alsoNear(Place $place, ?string $pincode, int $limit): Collection
    {
        [$same, $other] = $this->near($pincode ?? $place->pincode)
            ->reject(fn (NearbyEntry $e): bool => ! $e->isStore && $e->id === (int) $place->id)
            ->partition(fn (NearbyEntry $e): bool => in_array((int) $place->category_id, $e->categoryIds, true));

        return $same->concat($other)->take($limit)->values();
    }

    private function area(string $pincode, int $km): AroundPincode
    {
        return new AroundPincode($pincode, $this->pincodes->located($pincode), (float) $km);
    }
}
