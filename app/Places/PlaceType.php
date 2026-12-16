<?php

declare(strict_types=1);

namespace App\Places;

/**
 * The kinds of public place we list.
 *
 * This enum is the whitelist: a `?type=` value that is not a case here is
 * simply not a type, and only these cases are turned into a search (see
 * App\Places\Google\GooglePlaceTypes).
 */
enum PlaceType: string
{
    case Petrol = 'petrol';
    case Hospital = 'hospital';
    case Hotel = 'hotel';
    case Restaurant = 'restaurant';
    case Pharmacy = 'pharmacy';
    case Atm = 'atm';
    case Ev = 'ev';
    case Parking = 'parking';

    /** Singular, for a card ("Hospital"). Also the name of an unnamed place. */
    public function label(): string
    {
        return match ($this) {
            self::Petrol => 'Petrol Pump',
            self::Hospital => 'Hospital',
            self::Hotel => 'Hotel',
            self::Restaurant => 'Restaurant',
            self::Pharmacy => 'Pharmacy',
            self::Atm => 'ATM',
            self::Ev => 'EV Charging',
            self::Parking => 'Parking',
        };
    }

    /** Plural, for the tab ("Hospitals"). */
    public function tabLabel(): string
    {
        return match ($this) {
            self::Petrol => 'Petrol Pumps',
            self::Hospital => 'Hospitals',
            self::Hotel => 'Hotels',
            self::Restaurant => 'Restaurants',
            self::Pharmacy => 'Pharmacies',
            self::Atm => 'ATMs',
            self::Ev => 'EV Charging',
            self::Parking => 'Parking',
        };
    }

    /** The design's tab icon, as an HTML entity (fixed text, safe to echo raw). */
    public function icon(): string
    {
        return match ($this) {
            self::Petrol => '&#9981;',
            self::Hospital, self::Pharmacy => '&#10010;',
            self::Hotel => '&#8962;',
            self::Restaurant => '&#9832;',
            self::Atm => '&#8377;',
            self::Ev => '&#9889;',
            self::Parking => 'P',
        };
    }
}
