<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

/**
 * The services a customer added to book. Every method filters on the customer
 * id, so another customer's list can never be read.
 */
interface CartServiceRepositoryContract
{
    /**
     * The whole list by shop, the shop added to last first. The names are for
     * saying which service is gone; what is shown is read from the catalog.
     *
     * @return array<int, array<int, string>> shop id => service id => name, in the order they were added
     */
    public function namesForCustomer(int $customerId): array;

    /** How many services, for the number on the header's cart icon. */
    public function countForCustomer(int $customerId): int;
}
