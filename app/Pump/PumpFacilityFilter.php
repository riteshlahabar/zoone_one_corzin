<?php

declare(strict_types=1);

namespace App\Pump;

use App\Enums\PumpFacilityType;

/** The facilities a customer can narrow the list of petrol pumps by, from its design. */
enum PumpFacilityFilter: string
{
    case Air = 'air';
    case Nitrogen = 'nitrogen';
    case Washroom = 'washroom';
    case Atm = 'atm';
    case Food = 'food';
    case CarWash = 'wash';

    public function label(): string
    {
        return match ($this) {
            self::Air => 'Free air',
            self::Nitrogen => 'Nitrogen air',
            self::Washroom => 'Washroom',
            self::Atm => 'ATM',
            self::Food => 'Food / convenience store',
            self::CarWash => 'Car wash',
        };
    }

    /** @return list<PumpFacilityType> any one of them will do */
    public function types(): array
    {
        return match ($this) {
            self::Air => [PumpFacilityType::FreeAir],
            self::Nitrogen => [PumpFacilityType::NitrogenAir],
            self::Washroom => [PumpFacilityType::Washroom],
            self::Atm => [PumpFacilityType::Atm],
            self::Food => [PumpFacilityType::Food, PumpFacilityType::ShoppingArea],
            self::CarWash => [PumpFacilityType::CarWash],
        };
    }
}
