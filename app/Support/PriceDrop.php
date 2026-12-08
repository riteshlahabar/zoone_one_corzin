<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The "25% OFF" badge, computed from the two prices and never stored, so the
 * badge can never contradict them. No compare-at price, or one not above the
 * price, means no badge.
 */
final class PriceDrop
{
    public static function percent(int $pricePaise, ?int $compareAtPaise): ?int
    {
        if ($compareAtPaise === null || $compareAtPaise <= $pricePaise || $compareAtPaise === 0) {
            return null;
        }

        $percent = (int) floor((($compareAtPaise - $pricePaise) * 100) / $compareAtPaise);

        return $percent > 0 ? $percent : null;
    }
}
