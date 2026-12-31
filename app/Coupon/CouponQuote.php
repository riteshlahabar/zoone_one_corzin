<?php

declare(strict_types=1);

namespace App\Coupon;

use App\Models\Coupon;
use App\Support\Money;

/**
 * The coupon on one basket, priced now: what it takes off, or why it no
 * longer applies. A quote with a problem takes nothing off.
 */
final readonly class CouponQuote
{
    public function __construct(
        public Coupon $coupon,
        public Money $discount,
        public ?string $problem = null,
    ) {}

    public function applies(): bool
    {
        return $this->problem === null;
    }

    /** The grand total after the discount. */
    public function payable(Money $grandTotal): Money
    {
        return $grandTotal->subtract($this->discount);
    }

    /** @return array<string, mixed> The snapshot columns of an order or a stay. */
    public function toOrderAttributes(): array
    {
        return [
            'coupon_id' => (int) $this->coupon->id,
            'coupon_code' => (string) $this->coupon->code,
        ];
    }
}
