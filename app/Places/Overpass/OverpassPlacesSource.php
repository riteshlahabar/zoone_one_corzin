<?php

declare(strict_types=1);

namespace App\Places\Overpass;

use App\Places\Contracts\NearbyPlacesSource;
use App\Places\OsmPlace;
use App\Places\PlacesUnavailable;
use App\Places\PlaceType;
use App\Serviceability\Haversine;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Support\Collection;

/**
 * NearbyPlacesSource over OpenStreetMap's Overpass API.
 *
 * The search point is rounded to 3 decimals (~110 m) before it is sent or
 * used as a cache key: the exact customer point never leaves the server, and
 * neighbours share one cached answer. Answers are cached (the app's cache
 * store — database on shared hosting) per (type, rounded point, radius);
 * failures are not cached. Only uncached lookups count against the
 * per-visitor limit, so browsing a cached area is never throttled.
 */
final class OverpassPlacesSource implements NearbyPlacesSource
{
    private const PRECISION = 3;

    public function __construct(
        private readonly OverpassClient $client,
        private readonly OverpassQuery $query,
        private readonly OsmElementNormaliser $normaliser,
        private readonly Cache $cache,
        private readonly RateLimiter $limiter,
        private readonly int $cacheSeconds,
        private readonly int $lookupsPerMinute,
    ) {}

    public function near(?PlaceType $type, float $lat, float $lng, int $radiusKm, string $requester): Collection
    {
        $radiusKm = in_array($radiusKm, self::RADII_KM, true) ? $radiusKm : self::RADII_KM[0];
        $rLat = round($lat, self::PRECISION);
        $rLng = round($lng, self::PRECISION);
        $key = sprintf('places:osm:near:%s:%.3F:%.3F:%d', $type?->value ?? 'all', $rLat, $rLng, $radiusKm);

        $rows = $this->remember($key, $requester, fn (): array => $this->fetch(
            $this->query->around($type, $rLat, $rLng, $radiusKm * 1000)
        ));

        return collect($rows)
            ->map(fn (array $row): OsmPlace => OsmPlace::fromArray($row))
            ->map(fn (OsmPlace $p): OsmPlace => $p->withDistance(Haversine::kilometres($lat, $lng, $p->lat, $p->lng)))
            ->sortBy(fn (OsmPlace $p): float => (float) $p->distanceKm)
            ->values();
    }

    public function find(string $osmType, int $osmId, string $requester): ?OsmPlace
    {
        if (! in_array($osmType, OsmPlace::OSM_TYPES, true) || $osmId < 1) {
            return null;
        }

        $rows = $this->remember("places:osm:element:{$osmType}:{$osmId}", $requester,
            fn (): array => $this->fetch($this->query->byId($osmType, $osmId)));

        foreach ($rows as $row) {
            if ($row['osm_type'] === $osmType && (int) $row['osm_id'] === $osmId) {
                return OsmPlace::fromArray($row);
            }
        }

        return null;
    }

    /**
     * @param  callable(): list<array<string, mixed>>  $fetch
     * @return list<array<string, mixed>>
     */
    private function remember(string $key, string $requester, callable $fetch): array
    {
        $cached = $this->cache->get($key);

        if (is_array($cached)) {
            return $cached;
        }

        $limitKey = 'places:osm:lookups:'.sha1($requester);

        if ($this->limiter->tooManyAttempts($limitKey, $this->lookupsPerMinute)) {
            throw PlacesUnavailable::busy();
        }

        $this->limiter->hit($limitKey, 60);
        $rows = $fetch();
        $this->cache->put($key, $rows, $this->cacheSeconds);

        return $rows;
    }

    /** @return list<array<string, mixed>> normalised rows, the cached form */
    private function fetch(string $query): array
    {
        $rows = [];

        foreach ($this->client->elements($query) as $element) {
            $place = $this->normaliser->normalise($element);

            if ($place !== null) {
                $rows[$place->osmType.$place->osmId] = $place->toArray();
            }
        }

        return array_values($rows);
    }
}
