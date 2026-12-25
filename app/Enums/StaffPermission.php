<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * What a seller may let a staff user do. Staff, KYC, bank details, wallet,
 * subscription, adding or publishing stores and the account itself are the
 * owner's alone and have no case here on purpose.
 *
 * A new area is one case here (with its label and hint) and its route names in
 * Modules\Seller\Access\RouteAreas. Until both exist only the owner can open it.
 */
enum StaffPermission: string
{
    use HasOptions;

    case Orders = 'orders';

    case Bookings = 'bookings';

    case Tables = 'tables';

    case Lodging = 'lodging';

    case Products = 'products';

    case Stock = 'stock';

    case Settings = 'settings';

    case Reviews = 'reviews';

    case Coupons = 'coupons';

    case Earnings = 'earnings';

    public function label(): string
    {
        return match ($this) {
            self::Orders => 'Orders',
            self::Bookings => 'Bookings',
            self::Tables => 'Table bookings',
            self::Lodging => 'Lodging',
            self::Products => 'Products and services',
            self::Stock => 'Stock and price',
            self::Settings => 'Shop settings',
            self::Reviews => 'Reviews',
            self::Coupons => 'Coupons',
            self::Earnings => 'Earnings',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Orders => 'Accept, reject and move orders, invoices and refund requests.',
            self::Bookings => 'Bookings, time slots, enquiries and booking rules.',
            self::Tables => 'Food shops: table bookings, tables and their timings.',
            self::Lodging => 'Lodging shops: room bookings, room view, room types and settings.',
            self::Products => 'Add, edit, import and delete, with their price and stock.',
            self::Stock => 'Only the stock and price list: price, in stock or not.',
            self::Settings => 'Profile, storefront, timings, location, coverage, open or closed, QR code.',
            self::Reviews => 'Read customer reviews.',
            self::Coupons => 'Create, edit and switch off coupons.',
            self::Earnings => 'See earnings and statements. No withdrawals.',
        };
    }
}
