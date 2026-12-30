<?php

declare(strict_types=1);

namespace App\Trader;

use App\Enums\TradeUnit;
use App\Support\Money;

/** "1,000 kg": a quantity as customers and sellers read it. */
final class TradeQuantity
{
    public static function label(?int $quantity, ?TradeUnit $unit): ?string
    {
        // Money groups digits the Indian way; without its paise it is a plain number.
        return $quantity === null || $unit === null ? null
            : substr(Money::fromPaise($quantity * 100)->format(symbol: false), 0, -3).' '.$unit->label();
    }
}
