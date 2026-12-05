<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Seller;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Repositories\Contracts\ServingStoreRepositoryContract;
use App\Serviceability\ServiceabilityChecker;
use App\Support\Pincode;

/**
 * Which approved stores reach a pincode. One class, one question.
 *
 * Lifted out of SellerRepository, which was answering it alongside its own forty
 * other queries and had grown past the 300-line rule. It is also the honest
 * place for it: ItemRepository needs the same answer and should not have to
 * depend on the whole seller repository to get it.
 */
final class ServingStoreRepository implements ServingStoreRepositoryContract
{
    public function __construct(
        private readonly PincodeRepositoryContract $pincodes,
        private readonly ServiceabilityChecker $serviceability,
    ) {}

    /**
     * Two steps, because the exact test is `distance <= zone_radius_km` and
     * that column cannot be used in arithmetic without the raw SQL CLAUDE.md
     * forbids:
     *
     *  1. A bounding box in SQL, sized by the widest zone any store declares,
     *     narrows thousands of rows to the handful nearby.
     *  2. Haversine refines the box's corners away in PHP, each store against
     *     its own radius.
     *
     * The result is a list of ids, so the *listing* query stays one paginated
     * SQL statement with a `whereIn` — server-side pagination is not traded
     * away for accuracy. The id list is bounded by how many stores sit in one
     * city-sized box, which for a hyperlocal marketplace is small; if that
     * ever stops being true, this is the one method to revisit.
     *
     * @return list<int>
     */
    public function idsServingPincode(string $pincode): array
    {
        $centroid = $this->pincodes->centroid($pincode);

        if ($centroid === null) {
            // Not in the dataset, so nothing can be measured. Fall back to the
            // smallest provable area: stores in that exact pincode.
            return Seller::query()
                ->approved()
                ->where('pincode', Pincode::normalise($pincode))
                ->pluck('id')
                ->all();
        }

        $widestZoneKm = (float) (Seller::query()->approved()->max('zone_radius_km') ?? 0);

        if ($widestZoneKm <= 0) {
            return [];
        }

        return Seller::query()
            ->approved()
            ->select(['id', 'lat', 'lng', 'zone_radius_km'])
            ->withinBox($centroid->lat, $centroid->lng, $widestZoneKm)
            ->get()
            ->filter(fn (Seller $seller): bool => $this->serviceability->covers(
                $seller,
                $centroid->lat,
                $centroid->lng,
            ))
            ->pluck('id')
            ->values()
            ->all();
    }
}
