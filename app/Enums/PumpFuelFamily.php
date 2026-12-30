<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/** What a customer looks for at a pump: a kind of fuel, or EV charging. */
enum PumpFuelFamily: string
{
    use HasOptions;

    case Petrol = 'petrol';
    case Diesel = 'diesel';
    case Cng = 'cng';
    case Ev = 'ev';

    public function label(): string
    {
        return match ($this) {
            self::Petrol => 'Petrol',
            self::Diesel => 'Diesel',
            self::Cng => 'CNG',
            self::Ev => 'EV charging',
        };
    }

    /** @return list<PumpFuelType> empty for EV charging, which is chargers */
    public function fuels(): array
    {
        return array_values(array_filter(PumpFuelType::cases(), fn (PumpFuelType $fuel): bool => $fuel->family() === $this));
    }
}
