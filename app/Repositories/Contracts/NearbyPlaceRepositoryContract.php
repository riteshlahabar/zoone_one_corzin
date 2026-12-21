<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Seller;
use App\Places\NearbyPage;
use App\Serviceability\AroundPincode;
use App\Support\NearbyPlace;
use Illuminate\Database\Query\Builder as QueryBuilder;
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
     * `within_km` of it (see AroundPincode); when there are none, the nearest
     * further away, serving it or not. Without one, or when one that cannot be
     * measured has none: every approved store by name, with no distance — an
     * unfiltered list is a better answer than an empty one.
     *
     * @param  array{pincode?: ?string, search?: string, business_type?: string, within_km?: int, open_now?: bool, sort?: string}  $filters
     * @return NearbyPage<NearbyPlace>
     */
    public function page(array $filters, int $perPage, int $page): NearbyPage;

    /**
     * Approved stores that serve a pincode and are near it, unsorted, each
     * with its further categories: the nearest, at most one more than
     * NearbyPage::CAP. `category_id` is a marketplace category the store sells
     * in, main or further.
     *
     * @param  array{search?: string, business_type?: string, open_now?: bool, category_id?: ?int}  $filters
     * @return Collection<int, NearbyPlace>
     */
    public function around(AroundPincode $around, array $filters = []): Collection;

    /**
     * As around(), however far away they are and whether or not they serve
     * the pincode: a store that does not can still be visited.
     *
     * @param  array{search?: string, business_type?: string, open_now?: bool, category_id?: ?int}  $filters
     * @return Collection<int, NearbyPlace>
     */
    public function nearest(AroundPincode $around, array $filters = []): Collection;

    /**
     * id, name and is_store (1) of every approved store, unordered, for a
     * union with the places' names().
     *
     * @param  array{search?: string, open_now?: bool, category_id?: ?int}  $filters
     */
    public function names(array $filters): QueryBuilder;

    /**
     * The approved stores of the given ids, unsorted, without a distance.
     *
     * @param  list<int>  $ids
     * @return Collection<int, NearbyPlace>
     */
    public function byIds(array $ids): Collection;

    /** @return list<int> the marketplace categories, main and further, of every approved store */
    public function categoryIds(): array;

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
