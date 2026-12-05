<?php

declare(strict_types=1);

namespace App\Serviceability;

use App\Models\Address;
use App\Models\Seller;
use App\Repositories\Contracts\PincodeRepositoryContract;

/**
 * Will this store deliver to this place.
 *
 * Three rules, in order of how much they know:
 *
 *  1. Both ends pinned — the address is inside the store's zone_radius_km.
 *  2. Only a pincode — resolve its centroid and measure that.
 *  3. The pincode is not in the dataset — fall back to an exact match against
 *     the store's own pincode, which is the smallest area the data can prove.
 *
 * Rule 2 is new, and it is why `coversPincode()` and `check()` can be trusted
 * to agree. Before the centroid table existed a typed address had no
 * coordinates at all, so rule 3 was the only fallback and a neighbouring
 * pincode well inside the store's radius was refused. A listing that filtered
 * on a radius would then have shown stores checkout went on to reject.
 *
 * Rule 3 survives for an unknown pincode, so no address that used to be
 * serviceable has stopped being so: rule 2 only ever adds.
 */
final class ServiceabilityChecker
{
    public function __construct(
        private readonly PincodeRepositoryContract $pincodes,
    ) {}

    public function check(Seller $seller, Address $address): bool
    {
        if ($address->hasCoordinates()) {
            return $this->covers($seller, (float) $address->lat, (float) $address->lng);
        }

        $pincode = trim((string) ($address->pincode ?? ''));

        if ($pincode === '') {
            return false;
        }

        return $this->coversPincode($seller, $pincode);
    }

    /**
     * The guest-reachable entry point: a pincode and nothing else.
     *
     * Every customer-side listing uses this. `check()` is for checkout, where
     * a chosen Address model exists — a storefront screen has no Address, and
     * a guest has no account to hold one.
     */
    public function coversPincode(Seller $seller, string $pincode): bool
    {
        $centroid = $this->pincodes->centroid($pincode);

        if ($centroid === null) {
            // Cannot measure, so prove the smallest thing instead.
            return $this->samePincode($seller, $pincode);
        }

        return $this->covers($seller, $centroid->lat, $centroid->lng);
    }

    /**
     * Distance against the store's own declared zone. Public because a list
     * screen resolves the customer's centroid once and then asks per store,
     * rather than resolving the same pincode once per row.
     */
    public function covers(Seller $seller, float $lat, float $lng): bool
    {
        return $this->distanceKm($seller, $lat, $lng) <= (float) $seller->zone_radius_km;
    }

    /** How far the store is from a point, in kilometres. */
    public function distanceKm(Seller $seller, float $lat, float $lng): float
    {
        return Haversine::kilometres(
            (float) $seller->lat,
            (float) $seller->lng,
            $lat,
            $lng,
        );
    }

    private function samePincode(Seller $seller, string $pincode): bool
    {
        return trim($pincode) === trim((string) $seller->pincode);
    }
}
