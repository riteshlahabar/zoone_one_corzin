<?php

declare(strict_types=1);

namespace App\SubscriptionCoupon;

use App\Models\SubscriptionCoupon;
use App\Support\Money;

/** One plan priced with one plan coupon: price, discount and what is left to pay. */
final readonly class SubscriptionCouponQuote
{
    /** @param  bool  $trimmed  the discount was lowered so the smallest possible payment is left */
    public function __construct(
        public SubscriptionCoupon $coupon,
        public Money $planPrice,
        public Money $discount,
        public bool $trimmed,
    ) {}

    public function total(): Money
    {
        return $this->planPrice->subtract($this->discount);
    }
}
