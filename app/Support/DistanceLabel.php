<?php

declare(strict_types=1);

namespace App\Support;

/** "800 m" under a kilometre, "2.4 km" above it, "About 2 km" to a rough pin, null when unknown. */
final class DistanceLabel
{
    /** @param  bool  $rough  the pin is only the middle of a pincode, so metres would claim too much */
    public static function for(?float $km, bool $rough = false): ?string
    {
        if ($km === null) {
            return null;
        }

        if ($rough) {
            return 'About '.max(1, (int) round($km)).' km';
        }

        // From 975 m on, the nearest 50 m is a kilometre.
        return $km < 0.975
            ? max(50, (int) (round($km * 20) * 50)).' m'
            : number_format($km, 1).' km';
    }
}
