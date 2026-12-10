<?php

declare(strict_types=1);

namespace App\Places;

/**
 * The kinds of public place looked up on OpenStreetMap.
 *
 * This enum is the whitelist: Overpass QL is built only from the tag lists
 * below, never from anything a visitor typed. A `?type=` value that is not a
 * case here is simply not a type.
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

    /**
     * The OSM tag key and the values that make an element this type.
     *
     * @return array{0: string, 1: list<string>}
     */
    public function tag(): array
    {
        return match ($this) {
            self::Petrol => ['amenity', ['fuel']],
            self::Hospital => ['amenity', ['hospital', 'clinic']],
            self::Hotel => ['tourism', ['hotel', 'guest_house']],
            self::Restaurant => ['amenity', ['restaurant', 'cafe', 'fast_food']],
            self::Pharmacy => ['amenity', ['pharmacy']],
            self::Atm => ['amenity', ['atm']],
            self::Ev => ['amenity', ['charging_station']],
            self::Parking => ['amenity', ['parking']],
        };
    }

    /**
     * Which type an OSM element is, from its tags, or null when it is none.
     *
     * @param  array<string, mixed>  $tags
     */
    public static function fromTags(array $tags): ?self
    {
        foreach (self::cases() as $type) {
            [$key, $values] = $type->tag();

            if (isset($tags[$key]) && in_array($tags[$key], $values, true)) {
                return $type;
            }
        }

        return null;
    }
}
