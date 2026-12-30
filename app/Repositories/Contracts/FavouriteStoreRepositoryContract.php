<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Builder;

/**
 * Favourite-store reads, scoped to the customer on every method. A favourite is
 * a store, or a nearby place the admin added.
 */
interface FavouriteStoreRepositoryContract
{
    /** The store's name or the place's: what the list is searched and sorted by. */
    public const NAME = 'coalesce(sellers.store_name, places.name)';

    /**
     * The Favourite Stores list, newest first. Each row carries `store_name`
     * from a join, for the sort and the search.
     */
    public function listQuery(int $customerId): Builder;

    public function has(int $customerId, int $sellerId): bool;

    public function hasPlace(int $customerId, int $placeId): bool;

    public function countForCustomer(int $customerId): int;
}
