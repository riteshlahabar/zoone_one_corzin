<?php

declare(strict_types=1);

namespace App\Places\Contracts;

use App\Places\OsmPlace;
use App\Places\PlacesUnavailable;
use App\Places\PlaceType;
use Illuminate\Support\Collection;

/**
 * Public places (hospitals, ATMs, fuel…) around a point, from an outside map
 * source. Screens depend on this, never on the Overpass classes.
 */
interface NearbyPlacesSource
{
    /** The radius choices, in km. The first is the default. */
    public const RADII_KM = [5, 2, 10];

    /**
     * Places of one type (null = every type) within the radius, nearest first,
     * each measured from the given point.
     *
     * `$requester` is an opaque key for the per-visitor lookup limit (the
     * screen passes the IP); the domain never reads the request itself.
     *
     * @return Collection<int, OsmPlace>
     *
     * @throws PlacesUnavailable
     */
    public function near(?PlaceType $type, float $lat, float $lng, int $radiusKm, string $requester): Collection;

    /**
     * One place by its OSM identity, or null when OSM has no such element or
     * it is not one of our place types.
     *
     * @throws PlacesUnavailable
     */
    public function find(string $osmType, int $osmId, string $requester): ?OsmPlace;
}
