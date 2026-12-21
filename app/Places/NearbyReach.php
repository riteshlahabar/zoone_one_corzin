<?php

declare(strict_types=1);

namespace App\Places;

/** How far a nearby list had to look for what it shows. */
enum NearbyReach
{
    /** No location chosen: everything, by name. */
    case Everywhere;

    /** In the pincode or within the chosen distance of it. */
    case Near;

    /** Nothing near: the nearest wherever they are. */
    case Further;

    /** The pincode has no map location and nothing in it: everything, by name. */
    case Unmeasured;
}
