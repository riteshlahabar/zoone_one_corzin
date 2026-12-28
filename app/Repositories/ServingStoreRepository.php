<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Seller;
use App\Repositories\Concerns\MatchesSalesCoverage;
use App\Repositories\Contracts\PincodeRepositoryContract;
use App\Repositories\Contracts\ServingStoreRepositoryContract;
use App\Support\Pincode;
use Illuminate\Database\Eloquent\Builder;

/**
 * Which stores sell to a pincode. One class, one question.
 *
 * Sales coverage decides it — all India, chosen states, chosen cities, chosen
 * pincodes, and always the shop's own pincode. A pickup-only store has no
 * areas: the pincodes of its own city see it. The old radius rule
 * (zone_radius_km around lat/lng) no longer decides availability; distance is
 * still shown, never used to hide a store. See docs/map/seller-coverage.md.
 */
final class ServingStoreRepository implements ServingStoreRepositoryContract
{
    use MatchesSalesCoverage;

    public function __construct(
        private readonly PincodeRepositoryContract $pincodes,
    ) {}

    /**
     * One SQL statement: trading stores (approved, KYC verified, plan
     * running) whose coverage matches. The coverage half is a `whereIn`
     * subquery over indexed columns, so this never loops per store.
     *
     * @return list<int>
     */
    public function idsServingPincode(string $pincode): array
    {
        $pincode = Pincode::normalise($pincode);

        if (! Pincode::isValid($pincode)) {
            return [];
        }

        $query = Seller::query()->trading()->select('sellers.id');
        $this->applyCoverage($query, $pincode);

        return array_map('intval', $query->pluck('sellers.id')->all());
    }

    public function sellerServesPincode(Seller $seller, string $pincode): bool
    {
        $pincode = Pincode::normalise($pincode);

        if (! Pincode::isValid($pincode)) {
            return false;
        }

        $query = Seller::query()->whereKey($seller->getKey());
        $this->applyCoverage($query, $pincode);

        return $query->exists();
    }

    private function applyCoverage(Builder $query, string $pincode): void
    {
        // An unknown pincode has no city or state to match, so only all
        // India, an exact pincode row and the shop's own pincode can reach it.
        $row = $this->pincodes->centroid($pincode);

        $this->whereCovers($query, $pincode, $row?->city, $row?->state);
    }
}
