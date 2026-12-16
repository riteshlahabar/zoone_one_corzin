<?php

declare(strict_types=1);

namespace App\Serviceability;

use App\Models\Address;
use App\Models\Seller;
use App\Repositories\Contracts\ServingStoreRepositoryContract;

/**
 * Will this store deliver to this place.
 *
 * Decided by the store's sales coverage against the address pincode — the
 * same rule every storefront listing filters on, through
 * ServingStoreRepositoryContract, so checkout never refuses a store a listing
 * offered, nor accepts one a listing hid.
 *
 * Coordinates no longer decide anything here. A pinned address is still
 * judged by its pincode: coverage is chosen by pincode, state and city, and
 * a radius around the shop would quietly contradict what the seller picked.
 * Distance survives for display only (`distanceKm()`).
 */
final class ServiceabilityChecker
{
    public function __construct(
        private readonly ServingStoreRepositoryContract $servingStores,
    ) {}

    public function check(Seller $seller, Address $address): bool
    {
        $pincode = trim((string) ($address->pincode ?? ''));

        return $pincode !== '' && $this->coversPincode($seller, $pincode);
    }

    /** The guest-reachable entry point: a pincode and nothing else. */
    public function coversPincode(Seller $seller, string $pincode): bool
    {
        return $this->servingStores->sellerServesPincode($seller, $pincode);
    }

    /** How far the store is from a point, in kilometres; null when the store has no location. Display only. */
    public function distanceKm(Seller $seller, float $lat, float $lng): ?float
    {
        return ! $seller->hasLocation() ? null : Haversine::kilometres(
            (float) $seller->lat,
            (float) $seller->lng,
            $lat,
            $lng,
        );
    }
}
