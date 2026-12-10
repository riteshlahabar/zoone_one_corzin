<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\SellerCoverage;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A store's sales coverage rows (states, cities, pincodes). All India is the
 * `covers_all_india` column. Matching lives in ServingStoreRepository.
 */
trait HasSalesCoverage
{
    public function coverages(): HasMany
    {
        return $this->hasMany(SellerCoverage::class);
    }
}
