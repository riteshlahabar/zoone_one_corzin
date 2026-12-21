<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Which surface an account belongs to. Panel middleware reads this and nothing else.
 */
enum UserRole: string
{
    use HasOptions;

    case Admin = 'admin';

    case Seller = 'seller';

    /** Staff of a seller account: what it may do is its SellerStaff row (App\Support\SellerMembership). */
    case SellerStaff = 'seller_staff';

    case Customer = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Seller => 'Seller',
            self::SellerStaff => 'Shop staff',
            self::Customer => 'Customer',
        };
    }

    /** Where this account lands after signing in. */
    public function homeRoute(): string
    {
        return match ($this) {
            self::Admin => 'admin.dashboard',
            self::Seller, self::SellerStaff => 'seller.dashboard',
            self::Customer => 'customer.home',
        };
    }

    /**
     * The roles that sign in on the seller login. A mobile number is unique
     * among them, because it signs in there.
     *
     * @return list<string>
     */
    public static function sellerLogins(): array
    {
        return [self::Seller->value, self::SellerStaff->value];
    }
}
