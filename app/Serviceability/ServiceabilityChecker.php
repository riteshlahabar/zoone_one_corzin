<?php

declare(strict_types=1);

namespace App\Serviceability;

use App\Models\Address;
use App\Models\Seller;

/**
 * Will this store deliver to this address.
 *
 * Two rules, in order of how much they know:
 *
 *  1. Both ends pinned — the address is inside the store's zone_radius_km.
 *  2. The address has no pin — its pincode must match the store's.
 *
 * The fallback exists because a typed address has no coordinates until the
 * customer drops a pin, and refusing every un-pinned address would close
 * checkout for anyone who types one in. It is deliberately strict: the same
 * pincode is the smallest area the data can prove, so a neighbouring pincode
 * inside the radius is refused rather than guessed at.
 */
final class ServiceabilityChecker
{
    public function check(Seller $seller, Address $address): bool
    {
        if (! $address->hasCoordinates()) {
            return $this->samePincode($seller, $address);
        }

        return $this->distanceKm($seller, $address) <= (float) $seller->zone_radius_km;
    }

    /** How far the address is from the store. Only called once it has a pin. */
    private function distanceKm(Seller $seller, Address $address): float
    {
        return Haversine::kilometres(
            (float) $seller->lat,
            (float) $seller->lng,
            (float) $address->lat,
            (float) $address->lng,
        );
    }

    private function samePincode(Seller $seller, Address $address): bool
    {
        return $address->pincode !== null
            && trim((string) $address->pincode) === trim((string) $seller->pincode);
    }
}
