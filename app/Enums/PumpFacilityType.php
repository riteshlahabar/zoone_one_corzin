<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/** The facilities a petrol pump may have (owner's list, 30/12/2026), with the design's icon and short text. */
enum PumpFacilityType: string
{
    use HasOptions;

    case Washroom = 'washroom';
    case LadiesWashroom = 'ladies_washroom';
    case DrinkingWater = 'drinking_water';
    case FirstAid = 'first_aid';
    case FreeAir = 'free_air';
    case NitrogenAir = 'nitrogen_air';
    case PucCentre = 'puc_centre';
    case CarWash = 'car_wash';
    case MinorVehicleHelp = 'minor_vehicle_help';
    case ShoppingArea = 'shopping_area';
    case Food = 'food';
    case Atm = 'atm';
    case Parking = 'parking';
    case DigitalPayments = 'digital_payments';

    public function label(): string
    {
        return match ($this) {
            self::Washroom => 'Washroom',
            self::LadiesWashroom => 'Ladies Washroom',
            self::DrinkingWater => 'Drinking Water',
            self::FirstAid => 'First Aid',
            self::FreeAir => 'Free Air',
            self::NitrogenAir => 'Nitrogen Air',
            self::PucCentre => 'PUC Centre',
            self::CarWash => 'Car Wash',
            self::MinorVehicleHelp => 'Minor Vehicle Help',
            self::ShoppingArea => 'Shopping Area',
            self::Food => 'Food & Refreshments',
            self::Atm => 'ATM',
            self::Parking => 'Parking Area',
            self::DigitalPayments => 'Digital Payments',
        };
    }

    public function note(): string
    {
        return match ($this) {
            self::Washroom => 'Customer restroom',
            self::LadiesWashroom => 'Separate facility',
            self::DrinkingWater => 'Customer drinking water',
            self::FirstAid => 'Basic first-aid kit',
            self::FreeAir => 'Tyre air check & fill',
            self::NitrogenAir => 'Nitrogen tyre fill',
            self::PucCentre => 'Pollution certificate',
            self::CarWash => 'Vehicle cleaning',
            self::MinorVehicleHelp => 'Basic assistance',
            self::ShoppingArea => 'Convenience store',
            self::Food => 'Snacks and beverages',
            self::Atm => 'Cash withdrawal',
            self::Parking => 'Vehicle parking',
            self::DigitalPayments => 'UPI, cards and wallets',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Washroom => '🚻',
            self::LadiesWashroom => '♀',
            self::DrinkingWater => '💧',
            self::FirstAid => '🩹',
            self::FreeAir => '💨',
            self::NitrogenAir => '◉',
            self::PucCentre => '📋',
            self::CarWash => '🚿',
            self::MinorVehicleHelp => '🛠',
            self::ShoppingArea => '🛍',
            self::Food => '☕',
            self::Atm => '🏧',
            self::Parking => '🅿',
            self::DigitalPayments => '💳',
        };
    }
}
