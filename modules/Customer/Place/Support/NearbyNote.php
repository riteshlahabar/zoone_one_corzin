<?php

declare(strict_types=1);

namespace Modules\Customer\Place\Support;

use App\Places\NearbyPage;
use App\Places\NearbyReach;

/** What a customer is told when a list had to look beyond their distance. Plain text. */
final class NearbyNote
{
    /** @return ?string null when the list is what was asked for, or empty */
    public static function for(NearbyPage $found, ?string $pincode, int $km, bool $filtered = false): ?string
    {
        if ($found->rows->total() === 0) {
            return null;
        }

        $nothing = $filtered ? 'Nothing matching your filters' : 'Nothing';
        $all = $filtered ? 'every match is' : 'everything is';

        return match ($found->reach) {
            NearbyReach::Everywhere, NearbyReach::Near => null,
            NearbyReach::Unmeasured => "We can't measure distance from pincode {$pincode} yet. {$nothing} is in it, so {$all} shown by name.",
            NearbyReach::Further => match (true) {
                $found->nearestKm === null => "{$nothing} within {$km} km of pincode {$pincode}. These have no exact map location, so no distance is shown.",
                // Something is close after all: a store that does not sell to the pincode.
                $found->nearestKm <= $km => "{$nothing} within {$km} km of pincode {$pincode} delivers there. Showing the nearest anyway.",
                default => "{$nothing} within {$km} km of pincode {$pincode}. Showing the nearest further away.",
            },
        };
    }
}
