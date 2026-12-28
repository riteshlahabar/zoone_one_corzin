<?php

declare(strict_types=1);

namespace App\Places;

use App\Serviceability\AroundPincode;

/** What a nearby list is limited to. */
enum NearbyReach
{
    /** No location chosen: everything, by name. */
    case Everywhere;

    /** Within the chosen distance; last, what is in the pincode without a map location. */
    case Near;

    /** The pincode has no map location, so nothing can be measured: only what is in it, by name. */
    case Unmeasured;

    public static function of(AroundPincode $around): self
    {
        return $around->isMeasured() ? self::Near : self::Unmeasured;
    }
}
