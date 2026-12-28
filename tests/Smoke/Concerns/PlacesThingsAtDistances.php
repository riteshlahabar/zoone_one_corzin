<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Models\Category;
use App\Models\Place;
use App\Models\Seller;

/**
 * Admin places and approved stores put a known number of kilometres from a
 * point, for the distance rules of Nearby Places. Needs BuildsASellerStore:
 * every store is a copy of its approved one.
 */
trait PlacesThingsAtDistances
{
    /** The point `$km` from another, at a compass bearing (0 north, 90 east); exact on App\Serviceability\Haversine's sphere. @return array{0: float, 1: float} */
    private function pointAt(float $lat, float $lng, float $km, float $bearing = 0): array
    {
        [$lat1, $lng1, $angle, $arc] = [deg2rad($lat), deg2rad($lng), deg2rad($bearing), $km / 6371.0];
        $lat2 = asin(sin($lat1) * cos($arc) + cos($lat1) * sin($arc) * cos($angle));

        return [rad2deg($lat2), rad2deg($lng1 + atan2(sin($angle) * sin($arc) * cos($lat1), cos($arc) - sin($lat1) * sin($lat2)))];
    }

    /** @param  array{0: float, 1: float}  $at */
    private function placeAt(string $name, array $at, Category $category, string $pincode = '411001'): Place
    {
        return Place::query()->create(['name' => $name, 'category_id' => $category->id, 'address_line' => '12 Station Road', 'area' => 'Camp',
            'city' => 'Pune', 'district' => 'Pune', 'state' => 'Maharashtra', 'pincode' => $pincode, 'lat' => $at[0], 'lng' => $at[1], 'is_active' => true]);
    }

    /** @param  array{0: float, 1: float}|null  $at  null: no map location */
    private function storeAt(string $name, ?array $at, string $pincode = '411001'): Seller
    {
        $store = $this->store->replicate();
        $store->forceFill(['store_name' => $name, 'slug' => str($name)->slug()->value(), 'pincode' => $pincode,
            'lat' => $at[0] ?? null, 'lng' => $at[1] ?? null, 'covers_all_india' => false])->save();

        return $store;
    }
}
