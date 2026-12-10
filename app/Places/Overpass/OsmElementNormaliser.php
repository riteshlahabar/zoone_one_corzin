<?php

declare(strict_types=1);

namespace App\Places\Overpass;

use App\Places\OsmPlace;
use App\Places\PlaceType;

/**
 * One raw Overpass element → an OsmPlace, or null when it is not a usable
 * place (no coordinates, not one of our types). Strings are trimmed and
 * length-capped; escaping is the view's job.
 */
final class OsmElementNormaliser
{
    private const MAX_TEXT = 200;

    /** @param array<string, mixed> $element */
    public function normalise(array $element): ?OsmPlace
    {
        $osmType = (string) ($element['type'] ?? '');
        $osmId = (int) ($element['id'] ?? 0);
        $tags = is_array($element['tags'] ?? null) ? $element['tags'] : [];
        $lat = $element['lat'] ?? $element['center']['lat'] ?? null;
        $lng = $element['lon'] ?? $element['center']['lon'] ?? null;
        $type = PlaceType::fromTags($tags);

        if (! in_array($osmType, OsmPlace::OSM_TYPES, true) || $osmId < 1
            || ! is_numeric($lat) || ! is_numeric($lng) || $type === null) {
            return null;
        }

        return new OsmPlace(
            $osmType,
            $osmId,
            $this->text($tags, ['name', 'name:en', 'brand']) ?? $type->label(),
            $type,
            (float) $lat,
            (float) $lng,
            $this->address($tags),
            $this->text($tags, ['opening_hours']),
            $this->text($tags, ['phone', 'contact:phone']),
            $this->website($tags),
        );
    }

    /**
     * @param  array<string, mixed>  $tags
     * @param  list<string>  $keys
     */
    private function text(array $tags, array $keys): ?string
    {
        foreach ($keys as $key) {
            $value = trim((string) ($tags[$key] ?? ''));

            if ($value !== '') {
                return mb_substr($value, 0, self::MAX_TEXT);
            }
        }

        return null;
    }

    /** @param array<string, mixed> $tags */
    private function address(array $tags): ?string
    {
        $street = trim(($this->text($tags, ['addr:housenumber']) ?? '').' '.($this->text($tags, ['addr:street']) ?? ''));
        $parts = array_filter([
            $street,
            $this->text($tags, ['addr:suburb']),
            $this->text($tags, ['addr:city']),
            $this->text($tags, ['addr:postcode']),
        ], fn (?string $part): bool => $part !== null && $part !== '');

        return $parts === [] ? $this->text($tags, ['addr:full']) : implode(', ', $parts);
    }

    /** Only an http(s) URL survives — never javascript:, data: or a bare host. */
    private function website(array $tags): ?string
    {
        $url = $this->text($tags, ['website', 'contact:website']);

        if ($url === null || ! preg_match('#^https?://#i', $url) || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        return $url;
    }
}
