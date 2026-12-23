<?php

declare(strict_types=1);

namespace App\Pricing\Data;

use App\Models\CommissionSlab;
use App\Pricing\CommissionCharge;
use App\Support\Money;

/**
 * The commission one of a store's items is charged at today: the slab that
 * applies (none when ZooneOne has set none) and the item's GST rate, which
 * decides the price the percentage is taken on.
 */
final readonly class CommissionRate
{
    public function __construct(
        public ?CommissionSlab $slab,
        public int $gstRateBps,
    ) {}

    /** No slab, or one that takes nothing (a Subscription-only store). */
    public function isNone(): bool
    {
        return $this->slab === null
            || ((int) $this->slab->rate_bps === 0 && $this->slab->flatFee()->isZero());
    }

    /** Commission on one sale at this price, through the one commission rule. */
    public function commissionOn(Money $price): Money
    {
        return $this->slab === null ? Money::zero() : CommissionCharge::on($this->slab, $price, $this->gstRateBps);
    }

    /** What the store keeps from one sale at this price. Never below zero. */
    public function receivesFrom(Money $price): Money
    {
        return $price->subtract($this->commissionOn($price));
    }
}
