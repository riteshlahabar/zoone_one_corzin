<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Seller;

/**
 * One row of the nearby places list: a store, how far it is from the
 * customer's chosen pincode, and its public rating.
 *
 * The distance is null when it cannot be measured — no location chosen, or a
 * pincode the centroid dataset does not hold. A card then says nothing about
 * distance rather than guessing one.
 */
final class NearbyPlace
{
    public function __construct(
        public readonly Seller $store,
        public readonly ?float $distanceKm,
        public readonly SellerRating $rating,
    ) {}

    /** "800 m" under a kilometre, "2.4 km" above it, null when unknown. */
    public function distanceLabel(): ?string
    {
        if ($this->distanceKm === null) {
            return null;
        }

        if ($this->distanceKm < 1.0) {
            return max(50, (int) (round($this->distanceKm * 20) * 50)).' m';
        }

        return number_format($this->distanceKm, 1).' km';
    }

    /** A Google Maps directions link to the store's pin, or its address when it has none. */
    public function directionsUrl(): string
    {
        return 'https://www.google.com/maps/search/?api=1&query='.urlencode($this->mapQuery());
    }

    /** The keyless Google Maps embed the design uses for its map preview. */
    public function mapEmbedUrl(): string
    {
        return 'https://www.google.com/maps?q='.urlencode($this->mapQuery()).'&z=15&output=embed';
    }

    private function mapQuery(): string
    {
        $store = $this->store;

        if ((float) $store->lat !== 0.0 || (float) $store->lng !== 0.0) {
            return $store->lat.','.$store->lng;
        }

        return trim($store->store_name.', '.$store->address_line.', '.$store->city.' '.$store->pincode);
    }
}
