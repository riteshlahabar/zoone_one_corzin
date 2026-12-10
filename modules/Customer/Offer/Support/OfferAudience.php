<?php

declare(strict_types=1);

namespace Modules\Customer\Offer\Support;

use App\Models\Seller;
use App\Repositories\Contracts\ServingStoreRepositoryContract;
use App\Serviceability\Haversine;
use App\Support\CustomerLocation;

/**
 * What the header's location means for offers: which stores' coupons the
 * customer may see (sales coverage of the chosen pincode) and how far each
 * store is from that pincode's centroid.
 *
 * No location chosen → null ids, so every trading store's offers show, the
 * same "unfiltered rather than empty" rule every storefront listing follows.
 */
final class OfferAudience
{
    public function __construct(
        private readonly CustomerLocation $location,
        private readonly ServingStoreRepositoryContract $servingStores,
    ) {}

    /** @return list<int>|null */
    public function sellerIds(): ?array
    {
        $pincode = $this->location->pincode();

        return $pincode === null ? null : $this->servingStores->idsServingPincode($pincode);
    }

    public function pincode(): ?string
    {
        return $this->location->pincode();
    }

    /** "1.2 km" / "Under 1 km", or null when there is no location or no store pin. */
    public function distanceTo(Seller $seller): ?string
    {
        $centroid = $this->location->centroid();

        if ($centroid === null || $seller->lat === null || $seller->lng === null) {
            return null;
        }

        $km = Haversine::kilometres((float) $seller->lat, (float) $seller->lng, $centroid->lat, $centroid->lng);

        return $km < 1 ? 'Under 1 km' : number_format($km, 1).' km';
    }
}
