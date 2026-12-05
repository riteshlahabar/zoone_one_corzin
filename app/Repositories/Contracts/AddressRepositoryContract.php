<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Address;
use Illuminate\Database\Eloquent\Collection;

/**
 * Address book lookups. Every method is scoped to the customer, so an address
 * id arriving from a form can only ever resolve inside that account.
 */
interface AddressRepositoryContract
{
    /** @return Collection<int, Address> default first, then newest */
    public function allForCustomer(int $customerId): Collection;

    public function findForCustomer(int $addressId, int $customerId): ?Address;

    /** What checkout preselects. Null until the customer saves their first. */
    public function defaultForCustomer(int $customerId): ?Address;

    public function countForCustomer(int $customerId): int;
}
