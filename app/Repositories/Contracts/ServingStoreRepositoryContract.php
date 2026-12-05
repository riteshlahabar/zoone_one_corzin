<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

/**
 * The one answer to "which stores reach this pincode".
 *
 * Its own contract rather than a method on SellerRepositoryContract, because
 * three callers need the same answer and must not each have their own: the
 * store directory, the product listings, and the service provider directory.
 * A product listing that disagreed with the store directory would offer an
 * item from a shop the directory had already hidden.
 */
interface ServingStoreRepositoryContract
{
    /**
     * Ids of APPROVED stores whose declared delivery zone covers the
     * centroid of `$pincode`.
     *
     * An empty list means nothing serves that pincode — which is a real
     * answer, and distinct from passing no pincode at all. A caller that has
     * no pincode must not call this: it should leave its query unfiltered,
     * because an empty storefront is a worse answer than an unfiltered one.
     *
     * A pincode that is valid but absent from the centroid table cannot be
     * measured, so it falls back to stores sitting in that exact pincode —
     * the smallest area the data can prove. See ServiceabilityChecker.
     *
     * @return list<int>
     */
    public function idsServingPincode(string $pincode): array;
}
