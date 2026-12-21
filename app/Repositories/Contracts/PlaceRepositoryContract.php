<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Place;
use App\Serviceability\AroundPincode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Nearby places the admin added. Only findListed(), around() and categoryIds() are for the storefront. */
interface PlaceRepositoryContract
{
    /** Every place, with its hours, category_name and subcategory_name, for the admin list and its export. */
    public function listQuery(): Builder;

    public function find(int $id): ?Place;

    /** A place customers may see, with its categories, photos and hours, or null. */
    public function findListed(int $id): ?Place;

    /**
     * Places customers may see near a pincode, unsorted, each with its hours and categories.
     *
     * @return Collection<int, Place>
     */
    public function around(AroundPincode $around, ?int $categoryId = null, string $search = ''): Collection;

    /** @return list<int> the marketplace categories of the places in the area, or of all of them */
    public function categoryIds(?AroundPincode $around): array;
}
