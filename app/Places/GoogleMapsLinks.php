<?php

declare(strict_types=1);

namespace App\Places;

/**
 * Google Maps addresses that need no API key and cost nothing: the Maps URLs
 * (https://developers.google.com/maps/documentation/urls/get-started) and the
 * free embed. They only show a point we hold; nothing is searched for.
 */
final class GoogleMapsLinks
{
    public static function directions(float $lat, float $lng): string
    {
        return self::directionsTo(self::point($lat, $lng));
    }

    /** To a written address, for a shop that has no position yet. */
    public static function directionsTo(string $destination): string
    {
        return 'https://www.google.com/maps/dir/?'.http_build_query(['api' => '1', 'destination' => $destination]);
    }

    /** The embed with one pin on the point. */
    public static function pinEmbed(float $lat, float $lng): string
    {
        return self::embed(['q' => self::point($lat, $lng), 'z' => 16]);
    }

    /** The embed centred on a point, without a pin. */
    public static function areaEmbed(float $lat, float $lng, int $zoom = 13): string
    {
        return self::embed(['ll' => self::point($lat, $lng), 'z' => $zoom]);
    }

    private static function point(float $lat, float $lng): string
    {
        return sprintf('%.6F,%.6F', $lat, $lng);
    }

    /** @param array<string, string|int> $query */
    private static function embed(array $query): string
    {
        return 'https://www.google.com/maps?'.http_build_query($query + ['output' => 'embed']);
    }
}
