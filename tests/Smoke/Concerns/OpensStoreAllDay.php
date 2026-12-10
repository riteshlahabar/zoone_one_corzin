<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Models\Seller;
use App\Models\SellerWeeklyHour;

/**
 * Widens every weekday of a store to 00:00–23:59:59 IST, so a test that needs
 * an open store does not fail when the suite happens to run at night.
 */
trait OpensStoreAllDay
{
    private function openAllDay(Seller $store): void
    {
        SellerWeeklyHour::query()
            ->where('seller_id', $store->id)
            ->update(['opens_at' => '00:00:00', 'closes_at' => '23:59:59', 'is_closed' => false]);

        $store->unsetRelation('weeklyHours');
    }
}
