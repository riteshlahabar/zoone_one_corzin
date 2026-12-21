<?php

declare(strict_types=1);

namespace App\Enums;

/** The storefront landing pages whose top banner image the admin can set. */
enum PageBannerPage: string
{
    case Categories = 'categories';
    case Stores = 'stores';
    case NearbyPlaces = 'places';
    case Services = 'services';
    case Offers = 'offers';

    public function label(): string
    {
        return match ($this) {
            self::Categories => 'Categories',
            self::Stores => 'Stores',
            self::NearbyPlaces => 'Nearby Places',
            self::Services => 'Services',
            self::Offers => 'Offers',
        };
    }

    /** The storefront page the banner shows on. */
    public function routeName(): string
    {
        return 'customer.'.$this->value;
    }

    /** @return list<string> */
    public static function keys(): array
    {
        return array_column(self::cases(), 'value');
    }
}
