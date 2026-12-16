<?php

declare(strict_types=1);

namespace App\Places;

/**
 * Google Maps addresses that need no API key and cost nothing: the Maps URLs
 * (https://developers.google.com/maps/documentation/urls/get-started) and the
 * same embed the home page uses. Everything variable is URL-encoded here.
 *
 * A search names the area in words ("411001, Pune, Maharashtra"). Google
 * ignores coordinates after "near" and answers with another city.
 */
final class GoogleMapsLinks
{
    /** Opens a search such as "Hospitals near 411001, Pune, Maharashtra". */
    public static function search(string $what, string $area): string
    {
        return self::url('search/', ['query' => $what.self::near($area)]);
    }

    /** The same search as a map to put in an iframe. */
    public static function searchEmbed(string $what, string $area): string
    {
        return self::embed($what.self::near($area), 14);
    }

    /** The words after what is searched for; public for the search box, which adds its own text in the browser. */
    public static function near(string $area): string
    {
        return ' near '.$area;
    }

    /** Opens one place by its Google place id. */
    public static function place(string $placeId, string $name): string
    {
        return self::url('search/', ['query' => $name, 'query_place_id' => $placeId]);
    }

    public static function directions(float $lat, float $lng, string $placeId): string
    {
        return self::url('dir/', ['destination' => self::point($lat, $lng), 'destination_place_id' => $placeId]);
    }

    public static function pointEmbed(float $lat, float $lng): string
    {
        return self::embed(self::point($lat, $lng), 16);
    }

    private static function point(float $lat, float $lng): string
    {
        return sprintf('%.6F,%.6F', $lat, $lng);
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
