<?php

declare(strict_types=1);

namespace App\Support;

/** "800 m" under a kilometre, "2.4 km" above it, null when unknown. */
final class DistanceLabel
{
    public static function for(?float $km): ?string
    {
        if ($km === null) {
            return null;
        }

        return $km < 1.0
            ? max(50, (int) (round($km * 20) * 50)).' m'
            : number_format($km, 1).' km';
    }
}
