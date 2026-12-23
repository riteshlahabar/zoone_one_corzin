<?php

declare(strict_types=1);

namespace App\Support;

use App\Pricing\CommissionCharge;
use App\Pricing\Data\CommissionRate;

/**
 * The "You will receive ₹X" line under a price a seller types (Meesho point
 * 3), so a payout holds no surprise. The figures come from CommissionRate,
 * the rule orders and bookings are charged by; this only words them.
 *
 * What a price alone cannot tell is said in the note: a coupon the seller
 * gives lowers the price commission is taken on, and the delivery or visit
 * fee is paid to the seller in full on top.
 */
final class YouWillReceive
{
    /**
     * @param  string  $per  'unit' for a product or dish, 'booking' for a service
     * @return array{text: string, note: string, warn: bool}
     */
    public static function forPrice(CommissionRate $rate, Money $price, string $per): array
    {
        $fees = 'Before any coupon you give. '.($per === 'booking' ? 'Visit fees' : 'Delivery fees').' are paid to you in full.';

        if ($rate->isNone()) {
            return self::line("You will receive {$price->format()} (no commission set)", $fees);
        }

        $commission = $rate->commissionOn($price);
        $receives = $rate->receivesFrom($price);
        $note = trim(self::howItIsWorkedOut($rate, $price, $per).' '.$fees);

        if (! $receives->greaterThan(Money::zero())) {
            return self::line("ZooneOne's commission ({$commission->format()}) takes the whole price, so you would receive {$receives->format()}. Set a higher price.", $note, warn: true);
        }

        return self::line("You will receive {$receives->format()} per {$per} ({$price->format()} price − {$commission->format()} ZooneOne commission at ".self::rateWords($rate).')', $note);
    }

    /** @return array{text: string, note: string, warn: bool} */
    public static function forVisitFee(Money $fee): array
    {
        return self::line("You will receive all of the {$fee->format()} visit fee: ZooneOne takes no commission on it.", '');
    }

    /** "10%", "5% + ₹2.00 flat fee" or "₹15.00 flat fee". */
    private static function rateWords(CommissionRate $rate): string
    {
        $bps = (int) $rate->slab->rate_bps;
        $flat = $rate->slab->flatFee();

        return implode(' + ', array_filter([
            $bps > 0 ? self::percent($bps) : null,
            $flat->isZero() ? null : $flat->format().' flat fee',
        ]));
    }

    /** The parts of the rule a price box hides: the percentage skips GST, the flat fee is per line. */
    private static function howItIsWorkedOut(CommissionRate $rate, Money $price, string $per): string
    {
        $bps = (int) $rate->slab->rate_bps;
        $flat = $rate->slab->flatFee();
        $parts = [];

        if ($bps > 0 && $rate->gstRateBps > 0) {
            $base = CommissionCharge::withoutGst($price, $rate->gstRateBps);
            $parts[] = self::percent($bps)." is taken on {$base->format()}, the price without ".self::percent($rate->gstRateBps).' GST.';
        }

        if (! $flat->isZero()) {
            $parts[] = "The {$flat->format()} flat fee is charged once per ".($per === 'booking' ? 'booking.' : 'order line.');
        }

        return implode(' ', $parts);
    }

    /** 1000 bps → "10%", 1250 → "12.5%". */
    private static function percent(int $bps): string
    {
        return rtrim(rtrim(number_format($bps / 100, 2, '.', ''), '0'), '.').'%';
    }

    /** @return array{text: string, note: string, warn: bool} */
    private static function line(string $text, string $note, bool $warn = false): array
    {
        return ['text' => $text, 'note' => $note, 'warn' => $warn];
    }
}
