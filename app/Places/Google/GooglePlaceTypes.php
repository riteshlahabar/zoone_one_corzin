<?php

declare(strict_types=1);

namespace App\Places\Google;

use App\Places\PlaceType;

/**
 * Our place types in Google's words, all from "Table A" of
 * https://developers.google.com/maps/documentation/places/web-service/place-types
 * (the only names a search may ask for).
 */
final class GooglePlaceTypes
{
    /**
     * What to ask Google for. Null means every type we list.
     *
     * @return list<string>
     */
    public static function for(?PlaceType $type): array
    {
        return match ($type) {
            PlaceType::Petrol => ['gas_station'],
            PlaceType::Hospital => ['hospital', 'general_hospital', 'medical_clinic'],
            PlaceType::Hotel => ['hotel', 'guest_house'],
            PlaceType::Restaurant => ['restaurant', 'cafe', 'fast_food_restaurant'],
            PlaceType::Pharmacy => ['pharmacy', 'drugstore'],
            PlaceType::Atm => ['atm'],
            PlaceType::Ev => ['electric_vehicle_charging_station'],
            PlaceType::Parking => ['parking', 'parking_lot', 'parking_garage'],
            null => array_merge(...array_map(self::for(...), PlaceType::cases())),
        };
    }

    /**
     * Which of our types a Google place is. The searched type wins (a petrol
     * pump with an ATM is an ATM on the ATM tab), then Google's primary type,
     * then any type it carries.
     *
     * @param  list<string>  $googleTypes
     */
    public static function match(array $googleTypes, ?string $primaryType, ?PlaceType $searched): ?PlaceType
    {
        if ($searched !== null) {
            return array_intersect(self::for($searched), $googleTypes) === [] ? null : $searched;
        }

        foreach ([[$primaryType], $googleTypes] as $candidates) {
            foreach (PlaceType::cases() as $type) {
                if (array_intersect(self::for($type), $candidates) !== []) {
                    return $type;
                }
            }
        }

        return null;
    }
}
