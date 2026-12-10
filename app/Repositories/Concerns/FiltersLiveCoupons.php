<?php

declare(strict_types=1);

namespace App\Repositories\Concerns;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * The one "live coupon" rule, shared by CouponRepository (cart, checkout)
 * and OfferRepository (storefront Offers pages): active, not blocked by
 * admin, inside its window, and uses left.
 */
trait FiltersLiveCoupons
{
    private function live(Builder $query, DateTimeInterface $now): Builder
    {
        return $query
            ->where('is_active', true)
            ->whereNull('blocked_at')
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>=', $now)
            ->where(fn (Builder $q) => $q->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit'));
    }
}
