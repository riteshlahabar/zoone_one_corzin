<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\SellerCoverage;
use Illuminate\Support\Collection;

/** One store's own coverage rows, for its Sales coverage screen. */
interface SellerCoverageRepositoryContract
{
    /** @return Collection<int, SellerCoverage> */
    public function forSeller(int $sellerId): Collection;
}
