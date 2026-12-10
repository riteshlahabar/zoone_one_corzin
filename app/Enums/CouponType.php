<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/** How a seller coupon takes money off: a percentage (capped) or a flat amount. */
enum CouponType: string
{
    use HasOptions;

    case Percent = 'percent';

    case Flat = 'flat';

    public function label(): string
    {
        return match ($this) {
            self::Percent => 'Percent off',
            self::Flat => 'Flat ₹ off',
        };
    }

    public function colour(): string
    {
        return match ($this) {
            self::Percent => 'primary',
            self::Flat => 'info',
        };
    }
}
