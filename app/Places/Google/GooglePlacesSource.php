<?php

declare(strict_types=1);

namespace App\Places\Google;

use App\Places\Contracts\NearbyPlacesSource;
use App\Places\PlacesUnavailable;
use App\Places\PlaceType;
use App\Places\PublicPlace;
use App\Serviceability\Haversine;
use Illuminate\Cache\RateLimiter;
use Illuminate\Support\Collection;

/**
 * NearbyPlacesSource over the Google Places API (New).
 *
 * NOTHING GOOGLE RETURNS IS CACHED OR STORED, on purpose. The Google Maps
 * Platform Terms, section 3.2.3(b), forbid caching its content; the only
 * exceptions are place ids (any time) and latitude/longitude (30 days):
 * https://developers.google.com/maps/documentation/places/web-service/policies
 * Names, addresses and hours are not covered, so do not add a cache here.
 *
 * Cost is held down instead by: asking only for the fields the screen shows
 * (Google bills a call at the dearest field in its mask), a capped result
 * count, opening hours only when the visitor asks for "Open now", and a
 * per-visitor limit on lookups.
 */
final class GooglePlacesSource implements NearbyPlacesSource
{
    /** "Nearby Search Pro" fields: what a card shows. */
    private const LIST_FIELDS = [
        'places.id', 'places.displayName.text', 'places.location', 'places.shortFormattedAddress',
        'places.primaryType', 'places.types', 'places.businessStatus', 'places.attributions',
    ];

    /** Adding this one moves a search to the dearer "Nearby Search Enterprise". */
    private const OPEN_NOW_FIELD = 'places.currentOpeningHours.openNow';

    /** "Place Details Enterprise" fields: what the details page shows. */
    private const DETAIL_FIELDS = [
        'id', 'displayName.text', 'location', 'formattedAddress', 'primaryType', 'types', 'businessStatus',
        'attributions', 'currentOpeningHours.openNow', 'currentOpeningHours.weekdayDescriptions',
        'internationalPhoneNumber', 'websiteUri',
    ];

    /** Decimals sent to Google (~110 m): the customer's exact point stays here. */
    private const PRECISION = 3;

    public function __construct(
        private readonly GooglePlacesClient $client,
        private readonly GooglePlaceMapper $mapper,
        private readonly RateLimiter $limiter,
        private readonly int $maxResults,
        private readonly int $lookupsPerMinute,
    ) {}

    public function near(
        ?PlaceType $type,
        float $lat,
        float $lng,
        int $radiusKm,
        bool $openNowOnly,
        string $requester,
    ): Collection {
        $radiusKm = in_array($radiusKm, self::RADII_KM, true) ? $radiusKm : self::RADII_KM[0];
        $this->countLookup($requester);

        $rows = $this->client->searchNearby([
            'includedTypes' => GooglePlaceTypes::for($type),
            'maxResultCount' => max(1, min(20, $this->maxResults)),
            'rankPreference' => 'DISTANCE',
            'languageCode' => 'en',
            'regionCode' => 'IN',
            'locationRestriction' => ['circle' => [
                'center' => ['latitude' => round($lat, self::PRECISION), 'longitude' => round($lng, self::PRECISION)],
                'radius' => $radiusKm * 1000,
            ]],
        ], $openNowOnly ? [...self::LIST_FIELDS, self::OPEN_NOW_FIELD] : self::LIST_FIELDS);

        // Google's own nearest-first order is kept as it came.
        return collect($rows)
            ->map(fn (array $row): ?PublicPlace => $this->mapper->map($row, $type))
            ->filter(fn (?PublicPlace $place): bool => $place !== null && (! $openNowOnly || $place->openNow === true))
            ->map(fn (PublicPlace $place): PublicPlace => $place
                ->withDistance(Haversine::kilometres($lat, $lng, $place->lat, $place->lng)))
            ->values();
    }

    public function find(string $placeId, string $requester): ?PublicPlace
    {
        if (! GooglePlaceMapper::isValidId($placeId)) {
            return null;
        }

        $this->countLookup($requester);
        $row = $this->client->place($placeId, self::DETAIL_FIELDS);

        return $row === null ? null : $this->mapper->map($row);
    }

    /** @throws PlacesUnavailable when this visitor has used up the minute's lookups */
    private function countLookup(string $requester): void
    {
        $key = 'places:lookups:'.sha1($requester);

        if ($this->limiter->tooManyAttempts($key, $this->lookupsPerMinute)) {
            throw PlacesUnavailable::busy();
        }

        $this->limiter->hit($key, 60);
    }
}
