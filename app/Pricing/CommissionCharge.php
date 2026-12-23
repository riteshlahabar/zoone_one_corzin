<?php

declare(strict_types=1);

namespace App\Pricing;

use App\Models\CommissionSlab;
use App\Support\GstSplit;
use App\Support\Money;

/**
 * The commission rule, in one place (requirements 8.1–8.3): the slab's rate
 * and flat fee are taken on what the customer pays without its GST (prices
 * are GST-inclusive), and never more than what the customer pays.
 *
 * Order lines (OrderLineData), bookings (BookingCommission) and the seller's
 * "You will receive" line all charge through here, so the figure a seller is
 * shown while typing a price is the one the order and the payout will carry.
 */
final class CommissionCharge
{
    /** Commission on an amount the customer pays (after any coupon), GST included. */
    public static function on(CommissionSlab $slab, Money $paid, int $gstRateBps): Money
    {
        $commission = $slab->commissionOn(self::withoutGst($paid, $gstRateBps));

        // A flat fee cannot exceed what it is charged on: without this a small
        // line with a large flat fee produces a negative payout, which the
        // unsigned money columns cannot even hold.
        return $commission->greaterThan($paid) ? $paid : $commission;
    }

    /** The price the percentage is taken on: the GST-inclusive amount less its GST. */
    public static function withoutGst(Money $inclusive, int $gstRateBps): Money
    {
        return Money::fromPaise(GstSplit::ofInclusive($inclusive->toPaise(), $gstRateBps)->taxablePaise);
    }
}
