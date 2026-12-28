<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Place;
use App\Serviceability\AroundPincode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;

/** Nearby places the admin added. The storefront reads all but listQuery() and find(). */
interface PlaceRepositoryContract
{
    /** Every place, with its hours, category_name and subcategory_name, for the admin list and its export. */
    public function listQuery(): Builder;

    public function find(int $id): ?Place;

    /** A place customers may see, with its categories, photos and hours, or null. */
    public function findListed(int $id): ?Place;

    /**
     * Places customers may see near the customer, unsorted, each with its hours
     * and categories: the nearest, at most one more than App\Places\NearbyPage::CAP.
     *
     * @param  array{search?: string, open_now?: bool, category_id?: ?int}  $filters
     * @return Collection<int, Place>
     */
    public function around(AroundPincode $around, array $filters = []): Collection;

    /**
     * As around(), however far away they are.
     *
     * @param  array{search?: string, open_now?: bool, category_id?: ?int}  $filters
     * @return Collection<int, Place>
     */
    public function nearest(AroundPincode $around, array $filters = []): Collection;

    /**
     * id, name and is_store (0) of every place customers may see, unordered,
     * for a union with the stores' names().
     *
     * @param  array{search?: string, open_now?: bool, category_id?: ?int}  $filters
     */
    public function names(array $filters): QueryBuilder;

    /**
     * Those of the given ids customers may see, unsorted, as around() loads them.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Place>
     */
    public function byIds(array $ids): Collection;

    /** @return list<int> the marketplace categories of every place customers may see */
    public function categoryIds(): array;
}
