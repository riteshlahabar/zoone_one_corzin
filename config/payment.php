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

    /*
    |---------------------------------------------------------------------------
    | Razorpay
    |---------------------------------------------------------------------------
    |
    | Used when PAYMENT_DRIVER=razorpay and both keys are set. Keys live in
    | .env only — never in the database, never in a screen. key_id is public
    | (Razorpay Checkout needs it in the browser); key_secret and
    | webhook_secret never leave the server.
    |
    | Webhook URL to register in the Razorpay dashboard:
    |   https://<your-domain>/seller/razorpay/webhook
    | Events: payment.captured, order.paid
    |
    */

    'razorpay' => [
        'key_id' => env('RAZORPAY_KEY_ID'),
        'key_secret' => env('RAZORPAY_KEY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
        'base_url' => env('RAZORPAY_BASE_URL', 'https://api.razorpay.com/v1'),
        'timeout' => 15,
    ],

];
