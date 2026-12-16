<?php

declare(strict_types=1);

namespace App\Support\Refund;

use App\Models\OrderLine;
use App\Support\Money;

/**
 * One returned product: what the customer paid for the returned quantity and
 * what part of it was commission and GST.
 *
 * The one pricing rule, from the order line's own snapshot. Paid = line total
 * less the line's coupon share (prices include GST). The full quantity gives
 * the line's exact figures; part of it is prorated and rounded down to whole
 * paise, so a refund can never be more than was paid. After an earlier refund
 * of the same line, it is the share of all units refunded so far less what
 * was already given, so every split of a line adds up to exactly its price.
 * App\Repositories\NetOfRefunds holds the same commission rule in SQL.
 */
final readonly class RefundedLine
{
    private function __construct(
        public int $orderLineId,
        public string $name,
        public int $qty,
        public int $amountPaise,
        public int $commissionPaise,
        public int $gstPaise,
    ) {}

    /** @param  int  $already  units of this line refunded before */
    public static function of(OrderLine $line, int $qty, int $already = 0): self
    {
        $share = fn (int $paise): int => self::share($paise, $line, $already + $qty) - self::share($paise, $line, $already);
        $paid = max(0, (int) $line->line_total_paise - (int) $line->discount_paise);

        return new self(
            orderLineId: (int) $line->id,
            name: (string) $line->item_name,
            qty: $qty,
            amountPaise: $share($paid),
            commissionPaise: $share((int) $line->commission_paise),
            gstPaise: $share((int) $line->gst_paise),
        );
    }

    public function amount(): Money
    {
        return Money::fromPaise($this->amountPaise);
    }

    private static function share(int $paise, OrderLine $line, int $qty): int
    {
        $ordered = max(1, (int) $line->quantity);

        return $qty >= $ordered ? $paise : intdiv($paise * $qty, $ordered);
    }
}
