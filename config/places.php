<?php

/*
 * Nearby public places (hospitals, ATMs, fuel…) from the Google Places API
 * (New). Read by App\Places. Without a key the places page offers Google Maps
 * links and the free embed instead, and nothing is sent to the API.
 */
return [

    'google' => [
        // Server-side only. Never print it, log it or send it to a browser.
        'key' => (string) env('GOOGLE_MAPS_API_KEY', ''),

        // Seconds. Shared hosting: a page must never hang on a slow reply.
        'timeout' => (int) env('GOOGLE_MAPS_TIMEOUT', 6),

        // Places asked for per search. Google allows 1 to 20.
        'max_results' => 20,
    ],

    // Google lookups allowed per visitor IP per minute.
    'lookups_per_minute' => 20,
];
