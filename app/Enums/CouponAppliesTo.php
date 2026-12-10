<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * What a seller coupon may be used on. Products and Services are also the two
 * places a coupon is checked (a basket, a booking); Both covers either.
 */
enum CouponAppliesTo: string
{
    use HasOptions;

    case Products = 'products';

    case Services = 'services';

    case Both = 'both';

    public function label(): string
    {
        return match ($this) {
            self::Products => 'Products',
            self::Services => 'Services',
            self::Both => 'Products and services',
        };
    }

    public function colour(): string
    {
        return match ($this) {
            self::Products => 'primary',
            self::Services => 'info',
            self::Both => 'success',
        };
    }

    /** Whether a coupon with this setting may be used where $use is happening. */
    public function covers(self $use): bool
    {
        return $this === self::Both || $this === $use;
    }
}
