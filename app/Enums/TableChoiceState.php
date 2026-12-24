<?php

declare(strict_types=1);

namespace App\Enums;

/** What one table is to a customer's party in a free time, as App\TableBooking\TableChooser reads it. Never stored. */
enum TableChoiceState
{
    case Available;
    case Booked;
    case Closed;
    case TooSmall;

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Available',
            self::Booked => 'Booked',
            self::Closed => 'Closed',
            self::TooSmall => 'Too small',
        };
    }
}
