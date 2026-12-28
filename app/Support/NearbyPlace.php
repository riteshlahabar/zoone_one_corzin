<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Seller;

/**
 * One row of the nearby places list: a store, how far it is from the customer
 * (their GPS position, else the centre of their pincode), and its public rating.
 *
 * The distance is null when it cannot be measured — no location chosen, or a
 * pincode or store with no place on the map. A card then says nothing about
 * distance rather than guessing one.
 */
final class NearbyPlace
{
    public function __construct(
        public readonly Seller $store,
        public readonly ?float $distanceKm,
        public readonly SellerRating $rating,
        /** The store's pin is only the middle of its pincode (ShopPin). */
        public readonly bool $isRough = false,
    ) {}

    /** "800 m" under a kilometre, "2.4 km" above it, "About 2 km" to a rough pin, null when unknown. */
    public function distanceLabel(): ?string
    {
        return DistanceLabel::for($this->distanceKm, $this->isRough);
    }

    public function directionsUrl(): string
    {
        return $this->store->directionsUrl();
    }

    /** The keyless Google Maps embed the design uses for its map preview. */
    public function mapEmbedUrl(): string
    {
        return 'https://www.google.com/maps?q='.urlencode($this->store->mapQuery()).'&z=15&output=embed';
    }
}
