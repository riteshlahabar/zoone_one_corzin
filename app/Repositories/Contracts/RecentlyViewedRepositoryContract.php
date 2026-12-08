<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Builder;

/**
 * Recently-viewed reads, scoped to the customer on every method.
 */
interface RecentlyViewedRepositoryContract
{
    /**
     * The Recently Viewed list, newest view first. Each row carries
     * `item_name` and `item_price_paise` from a join.
     */
    public function listQuery(int $customerId): Builder;

    public function countForCustomer(int $customerId): int;
}
