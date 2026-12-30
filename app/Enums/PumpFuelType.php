<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/** The fuels a petrol pump gives a price for, in the order customers see them. */
enum PumpFuelType: string
{
    use HasOptions;

    case Petrol = 'petrol';
    case PowerPetrol = 'power_petrol';
    case Diesel = 'diesel';
    case PowerDiesel = 'power_diesel';
    case Cng = 'cng';

    public function label(): string
    {
        return match ($this) {
            self::Petrol => 'Normal Petrol',
            self::PowerPetrol => 'Power Petrol',
            self::Diesel => 'Normal Diesel',
            self::PowerDiesel => 'Power Diesel',
            self::Cng => 'CNG',
        };
    }

    /** What the price is for: a litre, or a kilogram of gas. */
    public function unit(): string
    {
        return $this === self::Cng ? 'kg' : 'litre';
    }

    /** The one it is shown under: Petrol, Diesel or CNG. */
    public function family(): PumpFuelFamily
    {
        return match ($this) {
            self::Petrol, self::PowerPetrol => PumpFuelFamily::Petrol,
            self::Diesel, self::PowerDiesel => PumpFuelFamily::Diesel,
            self::Cng => PumpFuelFamily::Cng,
        };
    }
}
