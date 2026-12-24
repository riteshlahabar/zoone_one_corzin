<?php

declare(strict_types=1);

namespace App\Enums;

/** What one table is in one time slot of the day, as App\TableBooking\TableDay reads it. Never stored. */
enum TableSlotState
{
    case Free;
    case Booked;
    case WalkIn;
    case Closed;

    public function label(): string
    {
        return match ($this) {
            self::Free => 'Free',
            self::Booked => 'Booked',
            self::WalkIn => 'Walk-in',
            self::Closed => 'Closed',
        };
    }

    /** Cuba badge class. */
    public function colour(): string
    {
        return match ($this) {
            self::Free => 'success',
            self::Booked => 'primary',
            self::WalkIn => 'warning',
            self::Closed => 'secondary',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Free => 'fa-check',
            self::Booked => 'fa-calendar-check',
            self::WalkIn => 'fa-person-walking',
            self::Closed => 'fa-ban',
        };
    }
}
