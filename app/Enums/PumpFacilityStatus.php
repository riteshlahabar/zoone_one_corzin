<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum PumpFacilityStatus: string
{
    use HasOptions;

    case Available = 'available';
    case NotAvailable = 'not_available';
    case TemporarilyClosed = 'temporarily_closed';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Available',
            self::NotAvailable => 'Not available',
            self::TemporarilyClosed => 'Temporarily closed',
        };
    }

    /** The badge colour in the panels. */
    public function colour(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::NotAvailable => 'secondary',
            self::TemporarilyClosed => 'warning',
        };
    }
}
