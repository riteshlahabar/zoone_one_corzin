<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Models\Seller;
use App\Models\SellerWeeklyHour;
use App\Support\TradingHours;

/**
 * Gives a store the default week — every day 09:00–21:00 IST, none closed —
 * for any weekday it has no row for yet. Run when a store is created, so no
 * store is ever without hours; an existing row is never overwritten.
 */
final class SeedWeeklyHoursAction
{
    public function handle(Seller $seller): void
    {
        foreach (array_keys(TradingHours::DAY_NAMES) as $weekday) {
            SellerWeeklyHour::query()->firstOrCreate(
                ['seller_id' => $seller->getKey(), 'weekday' => $weekday],
                ['opens_at' => TradingHours::DEFAULT_OPENS, 'closes_at' => TradingHours::DEFAULT_CLOSES, 'is_closed' => false],
            );
        }
    }
}
