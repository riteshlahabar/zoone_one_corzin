<?php

/*
 * IFSC lookups: the bank and branch behind a code, from Razorpay's public
 * IFSC directory (no key, no account). Read by App\Banking.
 */
return [

    'ifsc' => [
        // Fixed on purpose, not an env value: only the code itself is appended.
        'url' => 'https://ifsc.razorpay.com',

        // Seconds. A seller waits for this, so it is short.
        'timeout' => 4,

        // Lookups that leave the server, per seller account per minute.
        'lookups_per_minute' => 10,

        // A branch rarely changes; a code not found today may be a new branch.
        'found_cache_days' => 30,
        'not_found_cache_minutes' => 10,
    ],
];
