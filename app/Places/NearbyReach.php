<?php

declare(strict_types=1);

namespace App\Places;

/** How far a nearby list had to look for what it shows. */
enum NearbyReach
{
    /** No location chosen: everything, by name. */
    case Everywhere;

    /** Within the chosen distance, or in the pincode when it has no map location. */
    case Near;

    /** Nothing measured within the distance: the nearest wherever they are. */
    case Further;

    /** The pincode has no map location and nothing in it: everything, by name. */
    case Unmeasured;
}
