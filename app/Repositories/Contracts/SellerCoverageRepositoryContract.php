<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\SellerCoverage;
use Illuminate\Support\Collection;

/** Coverage rows as rows. Whom they reach is ServingStoreRepositoryContract's. */
interface SellerCoverageRepositoryContract
{
    /** @return Collection<int, SellerCoverage> one store's own, for its Delivery Areas screen */
    public function forSeller(int $sellerId): Collection;

    /**
     * Cities stores chose that no pincode belongs to (any more), so they reach
     * nobody: a pincode import can rename a city.
     *
     * @return list<string> "City, State"
     */
    public function citiesWithoutPincodes(): array;
}
