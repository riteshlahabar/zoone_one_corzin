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

    case Customer = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Seller => 'Seller',
            self::Customer => 'Customer',
        };
    }

    /** Where this account lands after signing in. */
    public function homeRoute(): string
    {
        return match ($this) {
            self::Admin => 'admin.dashboard',
            self::Seller => 'seller.dashboard',
            self::Customer => 'customer.home',
        };
    }
}
