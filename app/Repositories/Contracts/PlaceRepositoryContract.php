<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Place;
use App\Places\PlaceType;
use App\Serviceability\AroundPincode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Nearby places the admin added. Only findActive() and around() are for the storefront. */
interface PlaceRepositoryContract
{
    /** Every place, with its hours, for the admin list and its export. */
    public function listQuery(): Builder;

    public function find(int $id): ?Place;

    /** An active place with its photos and hours, or null. */
    public function findActive(int $id): ?Place;

    /**
     * Active places near a pincode, unsorted, each with its hours.
     *
     * @return Collection<int, Place>
     */
    public function around(AroundPincode $around, ?PlaceType $type = null, string $search = ''): Collection;
}
