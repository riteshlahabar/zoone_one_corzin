<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Seller;

/**
 * The one answer to "which stores sell to this pincode".
 *
 * Every storefront listing (stores, products, services, home strips, nearby)
 * and every per-store check (item detail, checkout, bookings) asks here, so a
 * listing and checkout can never disagree.
 */
interface ServingStoreRepositoryContract
{
    /**
     * Ids of trading stores whose sales coverage includes `$pincode`: all
     * India, the pincode's state, its city, the pincode itself, or the shop's
     * own pincode. A pickup-only store serves its own city instead.
     *
     * An empty list is a real answer ("nobody sells here yet"). A caller with
     * no pincode must not call this — it leaves its query unfiltered.
     *
     * @return list<int>
     */
    public function idsServingPincode(string $pincode): array;

    /** The same coverage rule for one store, regardless of its trading state. */
    public function sellerServesPincode(Seller $seller, string $pincode): bool;
}
