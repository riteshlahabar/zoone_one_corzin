<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;
use Illuminate\Support\Arr;

/**
 * What a marketplace category sells (point 35, decisions #49, #64): its
 * subcategories inherit it. Product and Food list items; Service takes bookings
 * by date and time; Lodging lets rooms by the night, which are not items.
 * Petrol Pump and Market Yard only take enquiries (owner, 30/12/2026).
 */
enum BusinessType: string
{
    use HasOptions;

    case Product = 'product';
    case Food = 'food';
    case Service = 'service';
    case Lodging = 'lodging';
    case PetrolPump = 'petrol_pump';
    case MarketYard = 'market_yard';

    public function label(): string
    {
        return match ($this) {
            self::Product => 'Product',
            self::Food => 'Food',
            self::Service => 'Service',
            self::Lodging => 'Lodging',
            self::PetrolPump => 'Petrol Pump',
            self::MarketYard => 'Market Yard',
        };
    }

    /** "Product, Food, Service, Lodging, Petrol Pump or Market Yard", for hints and messages. */
    public static function choices(): string
    {
        return Arr::join(array_map(fn (self $type): string => $type->label(), self::cases()), ', ', ' or ');
    }

    /** What a person reads for where such a store sells (seller panel and admin). */
    public function areasLabel(): string
    {
        return match ($this) {
            self::Product, self::Food => 'Delivery Areas',
            self::Service, self::PetrolPump, self::MarketYard => 'Service Areas',
            self::Lodging => 'Booking Areas',
        };
    }

    /** Whether customers order from such a store: a basket, a minimum order, delivery or pickup. */
    public function takesOrders(): bool
    {
        return match ($this) {
            self::Product, self::Food => true,
            self::Service, self::Lodging, self::PetrolPump, self::MarketYard => false,
        };
    }

    /** The type this one belongs under: Lodging and Petrol Pump are kinds of Service (owner, 30/12/2026). Admin and the seller panel keep them apart. */
    public function under(): ?self
    {
        return match ($this) {
            self::Lodging, self::PetrolPump => self::Service,
            self::Product, self::Food, self::Service, self::MarketYard => null,
        };
    }

    /** The type customers find this one in: the type it belongs under, else itself. */
    public function shownAs(): self
    {
        return $this->under() ?? $this;
    }

    /** What customers get when they choose this type: itself and the types under it. @return list<self> */
    public function withTypesUnder(): array
    {
        return array_values(array_filter(self::cases(), fn (self $type): bool => $type === $this || $type->under() === $this));
    }

    /** Whether customers book at such a store, by the hour or by the night. Not every type under Service: a pump takes only enquiries. */
    public function takesBookings(): bool
    {
        return match ($this) {
            self::Service, self::Lodging => true,
            self::Product, self::Food, self::PetrolPump, self::MarketYard => false,
        };
    }

    /** No order, booking, coupon or payment: customers only ask the store. */
    public function enquiryOnly(): bool
    {
        return ! $this->takesOrders() && ! $this->takesBookings();
    }

    /** What customers call one listing of such a store: Product, Dish, Service, Room or Fuel. */
    public function listingNoun(): string
    {
        return match ($this) {
            self::Product, self::MarketYard => 'Product',
            self::Food => 'Dish',
            self::Service => 'Service',
            self::Lodging => 'Room',
            self::PetrolPump => 'Fuel',
        };
    }

    /** What customers call one thing ordered from a store of this type: Dish, else Product (an order holds no service). */
    public static function orderedNoun(?self $storeType): string
    {
        return ($storeType === self::Food ? self::Food : self::Product)->listingNoun();
    }

    /** The kind of item this business type adds; null for the types whose listings are not items. */
    public function itemKind(): ?ItemKind
    {
        return match ($this) {
            self::Product, self::Food => ItemKind::Product,
            self::Service => ItemKind::Service,
            self::Lodging, self::PetrolPump, self::MarketYard => null,
        };
    }
}
