<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\PincodeCentroid;
use App\Models\Seller;
use App\Repositories\Contracts\PincodeRepositoryContract;

/**
 * Whether a store's map location is its own, or only the middle of its
 * pincode, where a new store starts. The second may be replaced freely; the
 * first is where someone put the shop, so nothing moves it unasked.
 */
final class ShopPin
{
    public function __construct(private readonly PincodeRepositoryContract $pincodes) {}

    public function isOwn(Seller $store): bool
    {
        return $store->hasLocation() && ! self::isMiddle($store, $this->pincodes->located((string) $store->pincode));
    }

    /** @param  ?PincodeCentroid  $middle  the located row of the store's own pincode; null when it has none */
    public static function isMiddle(Seller $store, ?PincodeCentroid $middle): bool
    {
        return $middle !== null && self::samePlace($store->lat, $store->lng, (string) $middle->lat, (string) $middle->lng);
    }

    /** Equal to about ten centimetres, which is finer than any pin is put. */
    public static function samePlace(?string $lat, ?string $lng, ?string $otherLat, ?string $otherLng): bool
    {
        return abs((float) $lat - (float) $otherLat) <= 0.000001 && abs((float) $lng - (float) $otherLng) <= 0.000001;
    }
}
