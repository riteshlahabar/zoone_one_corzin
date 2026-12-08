<?php

/*
 * Customer-care contact shown on the storefront's Help & Support screen.
 * Each line is hidden while its value is empty, so the page never shows a
 * placeholder address or number to a real customer.
 */
return [
    'email' => env('SUPPORT_EMAIL'),
    'phone' => env('SUPPORT_PHONE'),
    'hours' => env('SUPPORT_HOURS', 'Monday – Saturday · 9:00 AM – 6:00 PM'),
];
