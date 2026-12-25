<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * What a marketplace category sells (point 35, decisions #49, #64): its
 * subcategories inherit it. Product and Food list items; Service takes bookings.
 */
enum BusinessType: string
{
    use HasOptions;

    case Product = 'product';
    case Food = 'food';
    case Service = 'service';
    case Lodging = 'lodging';

    public function label(): string
    {
        return match ($this) {
            self::Product => 'Product',
            self::Food => 'Food',
            self::Service => 'Service',
            self::Lodging => 'Lodging',
        };
    }

    /** What a person reads for where such a store sells (seller panel and admin). */
    public function areasLabel(): string
    {
        return $this === self::Service ? 'Service Areas' : 'Delivery Areas';
    }

    /** What customers call one listing of such a store: Product, Dish or Service. */
    public function listingNoun(): string
    {
        return match ($this) {
            self::Product => 'Product',
            self::Food => 'Dish',
            self::Service => 'Service',
        };
    }

    /** What customers call one thing ordered from a store of this type: Dish, else Product (an order holds no service). */
    public static function orderedNoun(?self $storeType): string
    {
        return ($storeType === self::Food ? self::Food : self::Product)->listingNoun();
    }

    /** The listing kind this business type adds. */
    public function itemKind(): ItemKind
    {
        return $this === self::Service ? ItemKind::Service : ItemKind::Product;
    }
}
