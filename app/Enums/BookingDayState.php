<?php

declare(strict_types=1);

namespace App\Enums;

/** What a customer's booking calendar says about one date. */
enum BookingDayState: string
{
    case Open = 'open';
    case Full = 'full';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Full => 'Full',
            self::Closed => 'Closed',
        };
    }

    public function canBePicked(): bool
    {
        return $this === self::Open;
    }
}
