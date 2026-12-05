<?php

declare(strict_types=1);

return [

    /*
    |---------------------------------------------------------------------------
    | Gateway driver
    |---------------------------------------------------------------------------
    |
    | Which App\Payment\Contracts\PaymentGateway implementation is bound.
    | PaymentServiceProvider holds the map of key => class, so adding the
    | Razorpay driver is one entry there and one value here — no caller
    | changes, because nothing outside that provider names a driver class.
    |
    | Stays "offline" until the Razorpay merchant account is open.
    |
    */

    'driver' => env('PAYMENT_DRIVER', 'offline'),

];
