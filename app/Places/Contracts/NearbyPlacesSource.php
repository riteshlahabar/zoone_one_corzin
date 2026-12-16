<?php

declare(strict_types=1);

namespace App\Places\Contracts;

use App\Places\PlacesUnavailable;
use App\Places\PlaceType;
use App\Places\PublicPlace;
use Illuminate\Support\Collection;

/**
 * Public places (hospitals, ATMs, fuel…) around a point, from an outside map
 * source. Screens depend on this, never on the provider's classes.
 */
interface NearbyPlacesSource
{
    /** The radius choices, in km. The first is the default. */
    public const RADII_KM = [5, 2, 10];

    /**
     * The nearest places of one type (null = every type) within the radius,
     * nearest first, each measured from the given point. The source caps how
     * many it returns.
     *
     * `$openNowOnly` keeps only places the source says are open; it can cost
     * more, so ask only when the visitor did.
     *
     * `$requester` is an opaque key for the per-visitor lookup limit (the
     * screen passes the IP); the domain never reads the request itself.
     *
     * @return Collection<int, PublicPlace>
     *
     * @throws PlacesUnavailable
     */
    public function near(
        ?PlaceType $type,
        float $lat,
        float $lng,
        int $radiusKm,
        bool $openNowOnly,
        string $requester,
    ): Collection;

    /**
     * One place by its provider id, or null when the id is malformed, unknown
     * or not one of our place types.
     *
     * @throws PlacesUnavailable
     */
    public function find(string $placeId, string $requester): ?PublicPlace;
}
