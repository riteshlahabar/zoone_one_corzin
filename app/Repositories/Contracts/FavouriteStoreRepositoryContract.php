<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Builder;

/**
 * Favourite-store reads, scoped to the customer on every method.
 */
interface FavouriteStoreRepositoryContract
{
    /**
     * The Favourite Stores list, newest first. Each row carries `store_name`
     * from a join, for the sort and the search.
     */
    public function listQuery(int $customerId): Builder;

    public function has(int $customerId, int $sellerId): bool;

    public function countForCustomer(int $customerId): int;
}
