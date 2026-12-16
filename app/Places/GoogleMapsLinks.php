<?php

declare(strict_types=1);

namespace App\Places;

/**
 * Google Maps addresses that need no API key and cost nothing: the Maps URLs
 * (https://developers.google.com/maps/documentation/urls/get-started) and the
 * same embed the home page uses. Everything variable is URL-encoded here.
 */
final class GoogleMapsLinks
{
    /** Opens a search such as "Hospitals near 18.5204,73.8567". */
    public static function search(string $what, float $lat, float $lng): string
    {
        return self::url('search/', ['query' => self::nearText($what, $lat, $lng)]);
    }

    /** The same search as a map to put in an iframe. */
    public static function searchEmbed(string $what, float $lat, float $lng): string
    {
        return self::embed(self::nearText($what, $lat, $lng), 14);
    }

    /** Opens one place by its Google place id. */
    public static function place(string $placeId, string $name): string
    {
        return self::url('search/', ['query' => $name, 'query_place_id' => $placeId]);
    }

    public static function directions(float $lat, float $lng, string $placeId): string
    {
        return self::url('dir/', ['destination' => self::point($lat, $lng, 6), 'destination_place_id' => $placeId]);
    }

    public static function pointEmbed(float $lat, float $lng): string
    {
        return self::embed(self::point($lat, $lng, 6), 16);
    }

    private static function nearText(string $what, float $lat, float $lng): string
    {
        return $what.' near '.self::point($lat, $lng, 4);
    }

    private static function point(float $lat, float $lng, int $decimals): string
    {
        return sprintf('%.'.$decimals.'F,%.'.$decimals.'F', $lat, $lng);
    }

    /** @param array<string, string> $query */
    private static function url(string $path, array $query): string
    {
        return 'https://www.google.com/maps/'.$path.'?'.http_build_query(['api' => '1'] + $query);
    }

    private static function embed(string $query, int $zoom): string
    {
        return 'https://www.google.com/maps?'.http_build_query(['q' => $query, 'z' => $zoom, 'output' => 'embed']);
    }
}
