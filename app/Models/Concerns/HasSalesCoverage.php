<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Enums\DeliveryType;
use App\Models\SellerCoverage;
use App\Support\SellerItemKinds;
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

    /**
     * Customers only collect their orders here, so the store has no delivery
     * areas: its own city sees it, and areas saved earlier wait unused. A
     * store without orders (BusinessType::takesOrders()) is never one, whatever its column holds.
     *
     * Its SQL twin is MatchesSalesCoverage::wherePickupOnly() — change both together.
     */
    public function isPickupOnly(): bool
    {
        return $this->delivery_type === DeliveryType::Pickup
            && SellerItemKinds::type($this)->takesOrders();
    }
}
