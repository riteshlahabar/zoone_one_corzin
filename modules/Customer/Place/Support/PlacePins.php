<?php

declare(strict_types=1);

namespace Modules\Customer\Place\Support;

use App\Models\Place;
use App\Models\PincodeCentroid;
use App\Places\NearbyEntry;
use App\Support\NearbyPlace;

/**
 * Places and stores as <x-map.google> pins, and the page each one opens.
 *
 * @phpstan-type Pin array{lat: float, lng: float, title: string, subtitle: string, url: string}
 */
final class PlacePins
{
    /** A map with more markers than this is unreadable, and heavy on a phone. */
    private const MAX = 100;

    public static function url(NearbyEntry $entry): string
    {
        return route($entry->isStore ? 'customer.place' : 'customer.place.listed', ['id' => $entry->id]);
    }

    /**
     * @param  iterable<NearbyEntry>  $entries
     * @return list<Pin>
     */
    public static function forEntries(iterable $entries): array
    {
        $pins = [];

        foreach ($entries as $entry) {
            if ($entry->lat !== null && $entry->lng !== null && count($pins) < self::MAX) {
                $pins[] = self::pin($entry->lat, $entry->lng, $entry->name, $entry->categoryLabel, self::url($entry));
            }
        }

        return $pins;
    }

    /** @return list<Pin> none when the store has no map location */
    public static function forStore(NearbyPlace $row): array
    {
        return self::forEntries([NearbyEntry::fromStore($row)]);
    }

    /** @return list<Pin> */
    public static function forPlace(Place $place): array
    {
        return self::forEntries([NearbyEntry::fromPlace($place, null)]);
    }

    /** @return array{lat: float, lng: float}|null */
    public static function centre(?PincodeCentroid $row): ?array
    {
        return $row?->hasLocation() ? ['lat' => (float) $row->lat, 'lng' => (float) $row->lng] : null;
    }

    /** @return Pin */
    private static function pin(float $lat, float $lng, string $title, string $subtitle, string $url): array
    {
        return compact('lat', 'lng', 'title', 'subtitle', 'url');
    }
}
