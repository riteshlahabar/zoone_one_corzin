<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\SellerCoverage;
use App\Repositories\Contracts\SellerCoverageRepositoryContract;
use Illuminate\Support\Collection;

final class SellerCoverageRepository implements SellerCoverageRepositoryContract
{
    public function forSeller(int $sellerId): Collection
    {
        return SellerCoverage::query()
            ->where('seller_id', $sellerId)
            ->orderBy('state')
            ->orderBy('city')
            ->orderBy('pincode')
            ->get();
    }
}
