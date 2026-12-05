<?php

declare(strict_types=1);

namespace App\Serviceability;

/**
 * Great-circle distance between two pins, in kilometres.
 *
 * Its own class because it is pure maths with no knowledge of stores or
 * addresses: ServiceabilityChecker decides what a distance means, this only
 * measures it.
 */
final class Haversine
{
    private const EARTH_RADIUS_KM = 6371.0;

    public static function kilometres(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return self::EARTH_RADIUS_KM * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
