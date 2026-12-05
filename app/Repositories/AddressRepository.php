<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Address;
use App\Repositories\Contracts\AddressRepositoryContract;
use Illuminate\Database\Eloquent\Collection;

final class AddressRepository implements AddressRepositoryContract
{
    public function allForCustomer(int $customerId): Collection
    {
        return Address::query()
            ->forCustomer($customerId)
            ->ordered()
            ->get();
    }

    public function findForCustomer(int $addressId, int $customerId): ?Address
    {
        return Address::query()
            ->forCustomer($customerId)
            ->whereKey($addressId)
            ->first();
    }

    public function defaultForCustomer(int $customerId): ?Address
    {
        return Address::query()
            ->forCustomer($customerId)
            ->ordered()
            ->first();
    }

    public function countForCustomer(int $customerId): int
    {
        return Address::query()->forCustomer($customerId)->count();
    }
}
