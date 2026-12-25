<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * What a marketplace category sells (point 35, decisions #49, #64): its
 * subcategories inherit it. Product and Food list items; Service takes bookings
 * by date and time; Lodging lets rooms by the night, which are not items.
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
        return match ($this) {
            self::Product, self::Food => 'Delivery Areas',
            self::Service => 'Service Areas',
            self::Lodging => 'Booking Areas',
        };
    }

    /** Whether customers order from such a store: a basket, a minimum order, delivery or pickup. */
    public function takesOrders(): bool
    {
        return match ($this) {
            self::Product, self::Food => true,
            self::Service, self::Lodging => false,
        };
    }

    /** What customers call one listing of such a store: Product, Dish, Service or Room. */
    public function listingNoun(): string
    {
        return match ($this) {
            self::Product => 'Product',
            self::Food => 'Dish',
            self::Service => 'Service',
            self::Lodging => 'Room',
        };
    }

    /** What customers call one thing ordered from a store of this type: Dish, else Product (an order holds no service). */
    public static function orderedNoun(?self $storeType): string
    {
        return ($storeType === self::Food ? self::Food : self::Product)->listingNoun();
    }

    /** The kind of item this business type adds; null for Lodging, whose rooms are not items. */
    public function itemKind(): ?ItemKind
    {
        return match ($this) {
            self::Product, self::Food => ItemKind::Product,
            self::Service => ItemKind::Service,
            self::Lodging => null,
        };
    }
}
