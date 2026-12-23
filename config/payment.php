<?php

declare(strict_types=1);

$useRazorpay = env('USE_RAZORPAY');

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
    | "simulated" for development and testing (answer 10): checkout works end
    | to end with signed callbacks and no money moving. "razorpay" once the
    | keys are set. "offline" turns online payment off (COD and manual only).
    |
    | USE_RAZORPAY is the simple switch and wins when it is set: true is
    | razorpay, false is simulated. Left out or empty, PAYMENT_DRIVER decides.
    | A value that is neither (a typing mistake) is razorpay: only a clear
    | "false" may let customers order without paying.
    |
    */

    'driver' => match (true) {
        $useRazorpay === null, is_string($useRazorpay) && trim($useRazorpay) === '' => env('PAYMENT_DRIVER', 'offline'),
        filter_var($useRazorpay, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) === false => 'simulated',
        default => 'razorpay',
    },

    /*
    |---------------------------------------------------------------------------
    | Razorpay
    |---------------------------------------------------------------------------
    |
    | Used when the driver above is razorpay and both keys are set. Keys live in
    | .env only — never in the database, never in a screen. key_id is public
    | (Razorpay Checkout needs it in the browser); key_secret and
    | webhook_secret never leave the server.
    |
    | Webhook URL to register in the Razorpay dashboard:
    |   https://<your-domain>/seller/razorpay/webhook
    | Events: payment.captured, order.paid, subscription.charged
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
