<?php

/*
 * Real nearby places (hospitals, ATMs, fuel…) from OpenStreetMap's Overpass
 * API. Read by App\Places. See docs/map/nearby-places-osm.md.
 */
return [

    'overpass' => [
        'endpoint' => env('OVERPASS_ENDPOINT', 'https://overpass-api.de/api/interpreter'),

        // Seconds. Shared hosting: a page must never hang on a slow mirror.
        'timeout' => (int) env('OVERPASS_TIMEOUT', 10),

        // Overpass asks clients to identify themselves. Generic on purpose.
        'user_agent' => env('OVERPASS_USER_AGENT', 'ZooneOne-Marketplace/1.0 (nearby places lookup)'),

        // Elements asked for per search.
        'max_results' => 60,
    ],

    // One search per (type, rounded point, radius) is reused for this long.
    'cache_hours' => 24,

    // Uncached Overpass lookups allowed per visitor IP per minute.
    'lookups_per_minute' => 20,
];
