<?php

declare(strict_types=1);

namespace App\Places;

use App\Places\Contracts\NearbyPlacesSource;
use Illuminate\Support\Collection;

/** Stands in while no Google key is set: sends nothing and says so. */
final class UnconfiguredPlacesSource implements NearbyPlacesSource
{
    public function near(
        ?PlaceType $type,
        float $lat,
        float $lng,
        int $radiusKm,
        bool $openNowOnly,
        string $requester,
    ): Collection {
        throw PlacesUnavailable::notConfigured();
    }

    public function find(string $placeId, string $requester): ?PublicPlace
    {
        throw PlacesUnavailable::notConfigured();
    }
}
