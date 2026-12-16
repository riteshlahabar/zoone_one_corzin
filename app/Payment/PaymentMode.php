<?php

declare(strict_types=1);

namespace App\Payment;

/** What online payment really does today, in the admin's words. */
enum PaymentMode
{
    case Off;
    case Simulated;
    case KeysMissing;
    case Test;
    case Live;

    public function label(): string
    {
        return match ($this) {
            self::Off => 'Off — cash / offline',
            self::Simulated => 'Practice mode — no real money is taken',
            self::KeysMissing => 'Off — the Razorpay account is not set up yet',
            self::Test => 'On — Razorpay test mode, no real money is taken',
            self::Live => 'On — Razorpay',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Off, self::KeysMissing => 'Off',
            self::Simulated => 'Practice',
            self::Test => 'Test',
            self::Live => 'Live',
        };
    }

    public function colour(): string
    {
        return $this === self::Live ? 'success' : 'warning';
    }
}
