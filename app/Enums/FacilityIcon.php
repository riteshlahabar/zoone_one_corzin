<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * The icons a lodge can give its facilities. Only the key is stored.
 *
 * The pictures are characters of the Font Awesome file in
 * public/assets/fonts/font-awesome: the panels load it for every icon, the
 * storefront through customer::lodging.facilities-css. Drawn by
 * x-lodging.facility-icon.
 */
enum FacilityIcon: string
{
    use HasOptions;

    case Wifi = 'wifi';
    case Ac = 'ac';
    case Fan = 'fan';
    case Tv = 'tv';
    case HotWater = 'hot_water';
    case Bathroom = 'bathroom';
    case Breakfast = 'breakfast';
    case Restaurant = 'restaurant';
    case Kitchen = 'kitchen';
    case DrinkingWater = 'drinking_water';
    case Fridge = 'fridge';
    case Kettle = 'kettle';
    case Parking = 'parking';
    case Lift = 'lift';
    case PowerBackup = 'power_backup';
    case Laundry = 'laundry';
    case RoomService = 'room_service';
    case Housekeeping = 'housekeeping';
    case Reception = 'reception';
    case Cctv = 'cctv';
    case FirstAid = 'first_aid';
    case SwimmingPool = 'swimming_pool';
    case Gym = 'gym';
    case Garden = 'garden';
    case Balcony = 'balcony';
    case WorkDesk = 'work_desk';
    case Wardrobe = 'wardrobe';
    case Wheelchair = 'wheelchair';
    case PickupDrop = 'pickup_drop';
    /** For anything that has no icon of its own. */
    case Tick = 'tick';

    public function label(): string
    {
        return match ($this) {
            self::Wifi => 'Wi-Fi',
            self::Ac => 'AC',
            self::Fan => 'Fan',
            self::Tv => 'TV',
            self::HotWater => 'Hot water',
            self::Bathroom => 'Bathroom',
            self::Breakfast => 'Breakfast',
            self::Restaurant => 'Restaurant',
            self::Kitchen => 'Kitchen',
            self::DrinkingWater => 'Drinking water',
            self::Fridge => 'Fridge',
            self::Kettle => 'Kettle',
            self::Parking => 'Parking',
            self::Lift => 'Lift',
            self::PowerBackup => 'Power backup',
            self::Laundry => 'Laundry',
            self::RoomService => 'Room service',
            self::Housekeeping => 'Housekeeping',
            self::Reception => '24-hour reception',
            self::Cctv => 'CCTV',
            self::FirstAid => 'First aid',
            self::SwimmingPool => 'Swimming pool',
            self::Gym => 'Gym',
            self::Garden => 'Garden',
            self::Balcony => 'Balcony',
            self::WorkDesk => 'Work desk',
            self::Wardrobe => 'Wardrobe',
            self::Wheelchair => 'Wheelchair access',
            self::PickupDrop => 'Pick-up and drop',
            self::Tick => 'Tick mark',
        };
    }

    /** The character of the solid Font Awesome font; the name after it is Font Awesome's own. */
    public function glyph(): string
    {
        return match ($this) {
            self::Wifi => "\u{f1eb}", // wifi
            self::Ac => "\u{f2dc}", // snowflake
            self::Fan => "\u{f863}", // fan
            self::Tv => "\u{f26c}", // tv
            self::HotWater => "\u{f2cc}", // shower
            self::Bathroom => "\u{f2cd}", // bath
            self::Breakfast => "\u{f0f4}", // mug-saucer
            self::Restaurant => "\u{f2e7}", // utensils
            self::Kitchen => "\u{e51a}", // kitchen-set
            self::DrinkingWater => "\u{e4c5}", // bottle-water
            self::Fridge => "\u{f76b}", // temperature-low
            self::Kettle => "\u{f7b6}", // mug-hot
            self::Parking => "\u{f540}", // square-parking
            self::Lift => "\u{e16d}", // elevator
            self::PowerBackup => "\u{e55b}", // plug-circle-bolt
            self::Laundry => "\u{e519}", // jug-detergent
            self::RoomService => "\u{f562}", // bell-concierge
            self::Housekeeping => "\u{f51a}", // broom
            self::Reception => "\u{f017}", // clock
            self::Cctv => "\u{f03d}", // video
            self::FirstAid => "\u{f479}", // kit-medical
            self::SwimmingPool => "\u{f5c4}", // person-swimming
            self::Gym => "\u{f44b}", // dumbbell
            self::Garden => "\u{f1bb}", // tree
            self::Balcony => "\u{f52b}", // door-open
            self::WorkDesk => "\u{f109}", // laptop
            self::Wardrobe => "\u{f553}", // shirt
            self::Wheelchair => "\u{f193}", // wheelchair
            self::PickupDrop => "\u{f5b6}", // van-shuttle
            self::Tick => "\u{f058}", // circle-check
        };
    }
}
