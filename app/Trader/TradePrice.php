<?php

declare(strict_types=1);

namespace App\Trader;

use App\Enums\TradeUnit;
use App\Support\Money;

/** A trader's price range in words, whole rupees without ".00". */
final class TradePrice
{
    public const ASK = 'Ask for price';

    public static function label(?int $fromPaise, ?int $toPaise, ?TradeUnit $unit): string
    {
        return $fromPaise === null ? self::ASK : self::range($fromPaise, $toPaise).' / '.$unit?->label();
    }

    /** "₹1,200–1,600", or "₹1,200" when both ends are the same or there is no upper one. */
    public static function range(int $fromPaise, ?int $toPaise): string
    {
        $from = "\u{20B9}".self::rupees($fromPaise);

        return $toPaise === null || $toPaise === $fromPaise ? $from : $from.'–'.self::rupees($toPaise);
    }

    private static function rupees(int $paise): string
    {
        $text = Money::fromPaise($paise)->format(symbol: false);

        return str_ends_with($text, '.00') ? substr($text, 0, -3) : $text;
    }
}
