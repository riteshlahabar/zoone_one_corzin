<?php

declare(strict_types=1);

return [

    /*
    |---------------------------------------------------------------------------
    | Automatic deactivation of idle stores
    |---------------------------------------------------------------------------
    |
    | A store whose owner has not opened the seller panel for `days` is moved
    | to SellerStatus::Inactive by `sellers:deactivate-inactive`, which the
    | scheduler runs nightly. It stops trading until an admin verifies the
    | store and reactivates it from the review screen.
    |
    | `stamp_after_minutes` is how coarsely activity is recorded: the panel
    | rewrites last_active_at only once the stamp is older than this, so a
    | seller working all day costs a handful of writes rather than one per
    | request. It must stay far smaller than `days`.
    |
    */

    /*
    | The vendor registration verification code. Fixed until an SMS or mail
    | sender is wired in; set SELLER_REGISTRATION_OTP to change it.
    */
    'registration_otp' => (string) env('SELLER_REGISTRATION_OTP', '123456'),

    /*
    | Wallet. The smallest withdrawal a store may request, in paise
    | (50000 = ₹500). Set SELLER_WITHDRAWAL_MIN_PAISE to change it.
    */
    'wallet' => [
        'withdrawal_min_paise' => (int) env('SELLER_WITHDRAWAL_MIN_PAISE', 50000),
    ],

    'inactivity' => [
        'days' => (int) env('SELLER_INACTIVITY_DAYS', 30),
        'stamp_after_minutes' => 15,
    ],

];
