<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use App\Support\BusinessName;

/**
 * Who moved a booking. Only the two parties: bookings are between customer
 * and provider, and admin has no step in them (user decision, 05-12-2026).
 */
enum BookingActor: string
{
    use HasOptions;

    case Customer = 'customer';

    case Provider = 'provider';

    /** Admin cancels a booking with a reason (requirement 13.2). */
    case Admin = 'admin';

    /** Payment capture and the unpaid-booking sweep (requirement 7.1, answer 7). */
    case System = 'system';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Customer',
            self::Provider => 'Provider',
            self::Admin => BusinessName::current(),
            self::System => 'System',
        };
    }
}
