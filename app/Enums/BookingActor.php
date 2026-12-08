<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Who moved a booking. Only the two parties: bookings are between customer
 * and provider, and admin has no step in them (user decision, 05-12-2026).
 */
enum BookingActor: string
{
    use HasOptions;

    case Customer = 'customer';

    case Provider = 'provider';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Customer',
            self::Provider => 'Provider',
        };
    }
}
