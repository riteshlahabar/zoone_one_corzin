<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Seller;
use App\Support\NearbyPlace;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * "What is around me" for the storefront's Nearby Places screens.
 *
 * A place is an approved ZOONE ONE store — the only places the platform holds
 * real data for. Distance is measured from the store's own pin to the
 * customer's pincode centroid, which is a different question from
 * ServingStoreRepository's "whose delivery zone reaches me": a store two
 * kilometres away that does not deliver is still a nearby place to visit.
 */
interface NearbyPlaceRepositoryContract
{
    /** The radius choices the screen offers, in km. The first is the default. */
    public const RADII_KM = [5, 2, 10, 25];

    public const SORTS = ['nearest' => 'Nearest first', 'rating' => 'Top rated', 'name' => 'Name (A to Z)'];

    /**
     * One page of places.
     *
     * With a pincode the dataset knows: stores within `within_km` of it,
     * each with its distance. Without one, or with one the dataset does not
     * hold: every approved store (narrowed to those serving the pincode when
     * one is set), with no distance — an unfiltered list is a better answer
     * than an empty one.
     *
     * @param  array{pincode?: ?string, search?: string, super_category_id?: int, within_km?: int, open_now?: bool, sort?: string}  $filters
     * @return LengthAwarePaginator<int, NearbyPlace>
     */
    public function page(array $filters, int $perPage, int $page): LengthAwarePaginator;

    /** One place for `/places/{id}`, measured from the pincode when it can be. */
    public function find(int $sellerId, ?string $pincode): ?NearbyPlace;

    /**
     * A few other places for the "you may also like" strip: the same vertical
     * first, nearest first when distance is known.
     *
     * @return Collection<int, NearbyPlace>
     */
    public function alsoNearby(Seller $place, ?string $pincode, int $limit): Collection;
}
