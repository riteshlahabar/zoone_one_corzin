<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Seller;
use Illuminate\Support\Collection;

interface TopRatedStoreRepositoryContract
{
    /**
     * Trading stores whose published average is at least $minAverage over at
     * least $minReviews published reviews, best first. Each carries
     * reviews_avg (float) and reviews_total (int).
     *
     * @return Collection<int, Seller>
     */
    public function topRated(int $limit, float $minAverage, int $minReviews, ?string $servesPincode = null): Collection;
}
