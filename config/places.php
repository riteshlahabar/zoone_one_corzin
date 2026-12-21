<?php

/*
 * The Google map that shows our places and stores (x-map.google). The key is
 * printed in the page, because the Maps JavaScript API runs in the browser:
 * restrict it to this website's address in the Google Cloud console. Without
 * a key the pages use Google's free embed with one pin.
 */
return [
    'google' => [
        'key' => (string) env('GOOGLE_MAPS_API_KEY', ''),
    ],
];
