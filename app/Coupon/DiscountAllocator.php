<?php

declare(strict_types=1);

namespace App\Coupon;

/**
 * Splits an order-level discount across its lines in proportion to each
 * line's total. Every share is rounded down; the last line absorbs the
 * remainder, so the shares always sum to the discount exactly. No share ever
 * exceeds its own line, because the discount never exceeds the subtotal.
 */
final class DiscountAllocator
{
    /**
     * @param  list<int>  $lineTotals  paise, in line order
     * @return list<int> paise per line, same order
     */
    public static function allocate(int $discount, array $lineTotals): array
    {
        $subtotal = array_sum($lineTotals);

        if ($discount <= 0 || $subtotal <= 0) {
            return array_fill(0, count($lineTotals), 0);
        }

        $discount = min($discount, $subtotal);
        $shares = [];
        $given = 0;
        $last = count($lineTotals) - 1;

        foreach (array_values($lineTotals) as $i => $total) {
            $share = $i === $last
                ? $discount - $given
                : intdiv($discount * $total, $subtotal);

            $shares[] = $share;
            $given += $share;
        }

        return self::spillOver($shares, array_values($lineTotals));
    }

    /**
     * Only when the discount is within a few paise of the whole subtotal can
     * the rounding remainder push the last share past its line; hand the
     * excess back to earlier lines that still have room.
     *
     * @param  list<int>  $shares
     * @param  list<int>  $totals
     * @return list<int>
     */
    private static function spillOver(array $shares, array $totals): array
    {
        $last = count($shares) - 1;
        $excess = $shares[$last] - $totals[$last];

        for ($i = 0; $excess > 0 && $i < $last; $i++) {
            $room = min($excess, $totals[$i] - $shares[$i]);
            $shares[$i] += $room;
            $shares[$last] -= $room;
            $excess -= $room;
        }

        return $shares;
    }
}
