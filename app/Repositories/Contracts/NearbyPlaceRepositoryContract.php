<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Seller;
use App\Serviceability\AroundPincode;
use App\Support\NearbyPlace;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * "What is around me" for the storefront's Nearby Places screens.
 *
 * A place here is an approved ZOONE ONE store; the admin's own places are in
 * PlaceRepositoryContract. Distance is measured from the store's own pin to the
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
     * With a pincode: the stores serving it that are in it or within
     * `within_km` of it (see AroundPincode). Without one: every approved
     * store by name, with no distance — an unfiltered list is a better
     * answer than an empty one.
     *
     * @param  array{pincode?: ?string, search?: string, business_type?: string, within_km?: int, open_now?: bool, sort?: string}  $filters
     * @return LengthAwarePaginator<int, NearbyPlace>
     */
    public function page(array $filters, int $perPage, int $page): LengthAwarePaginator;

    /**
     * Approved stores that serve a pincode and are near it, unsorted, each
     * with its further categories. `category_id` is a marketplace category the
     * store sells in, main or further.
     *
     * @param  array{search?: string, business_type?: string, open_now?: bool, category_id?: ?int}  $filters
     * @return Collection<int, NearbyPlace>
     */
    public function around(AroundPincode $around, array $filters = []): Collection;

    /** @return list<int> the marketplace categories of those stores, or of every approved store */
    public function categoryIds(?AroundPincode $around): array;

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
