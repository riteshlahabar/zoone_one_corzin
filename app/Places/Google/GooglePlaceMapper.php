<?php

declare(strict_types=1);

namespace App\Places\Google;

use App\Places\PlaceType;
use App\Places\PublicPlace;

/**
 * One place from Google's JSON → a PublicPlace, or null when it is not usable
 * (bad id, no coordinates, not one of our types, closed for good). Strings are
 * trimmed and length-capped; escaping is the view's job.
 */
final class GooglePlaceMapper
{
    /** Google sets no maximum length; this one only keeps URLs sane. */
    public const ID_PATTERN = '[A-Za-z0-9_-]{10,500}';

    private const MAX_TEXT = 200;

    private const MAX_URL = 500;

    public static function isValidId(string $placeId): bool
    {
        return preg_match('/\A'.self::ID_PATTERN.'\z/', $placeId) === 1;
    }

    /** @param array<string, mixed> $row */
    public function map(array $row, ?PlaceType $searched = null): ?PublicPlace
    {
        $id = is_string($row['id'] ?? null) ? $row['id'] : '';
        $lat = data_get($row, 'location.latitude');
        $lng = data_get($row, 'location.longitude');
        $status = $row['businessStatus'] ?? null;
        $type = GooglePlaceTypes::match(
            array_values(array_filter((array) ($row['types'] ?? []), 'is_string')),
            is_string($row['primaryType'] ?? null) ? $row['primaryType'] : null,
            $searched,
        );

        if (! self::isValidId($id) || ! is_numeric($lat) || ! is_numeric($lng) || $type === null
            || $status === 'CLOSED_PERMANENTLY') {
            return null;
        }

        $openNow = data_get($row, 'currentOpeningHours.openNow');

        return new PublicPlace(
            id: $id,
            name: $this->text(data_get($row, 'displayName.text')) ?? $type->label(),
            type: $type,
            lat: (float) $lat,
            lng: (float) $lng,
            address: $this->text($row['formattedAddress'] ?? $row['shortFormattedAddress'] ?? null),
            openNow: $status === 'CLOSED_TEMPORARILY' ? false : (is_bool($openNow) ? $openNow : null),
            openingHours: $this->hours(data_get($row, 'currentOpeningHours.weekdayDescriptions')),
            phone: $this->text($row['internationalPhoneNumber'] ?? null),
            website: $this->url($row['websiteUri'] ?? null),
            attributions: $this->attributions($row['attributions'] ?? null),
        );
    }

    private function text(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';

        return $value === '' ? null : mb_substr($value, 0, self::MAX_TEXT);
    }

    /** Only an http(s) URL survives — never javascript:, data: or a bare host. */
    private function url(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';
        $usable = strlen($value) <= self::MAX_URL
            && preg_match('#^https?://#i', $value) === 1
            && filter_var($value, FILTER_VALIDATE_URL) !== false;

        return $usable ? $value : null;
    }

    /** @return list<string> */
    private function hours(mixed $lines): array
    {
        return array_slice(array_values(array_filter(array_map($this->text(...), is_array($lines) ? $lines : []))), 0, 7);
    }

    /** @return list<array{name: string, url: ?string}> */
    private function attributions(mixed $rows): array
    {
        $credits = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            $name = $this->text(data_get($row, 'provider'));

            if ($name !== null) {
                $credits[] = ['name' => $name, 'url' => $this->url(data_get($row, 'providerUri'))];
            }
        }

        return $credits;
    }
}
