<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use stdClass;

/**
 * A customer's returns across every store. historyQuery() carries store names,
 * orders and reasons, so it is for the admin console only; a seller screen
 * gets the number from App\Support\ReturnStreak.
 */
interface CustomerReturnRepositoryContract
{
    /**
     * Delivered orders, newest delivery first, for the customers among these
     * with at least one accepted return (nobody else can have a run). Each row
     * has customer_id, status, delivered_at, return_accepted and return_open.
     *
     * @param  list<int>  $customerIds
     * @return Collection<int, stdClass>
     */
    public function deliveredOutcomes(array $customerIds): Collection;

    /** One customer's return requests, newest first, with store, order and products. */
    public function historyQuery(int $customerId): Builder;
}
