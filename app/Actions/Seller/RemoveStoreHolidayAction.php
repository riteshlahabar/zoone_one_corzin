<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Models\Seller;
use App\Models\SellerHoliday;

/**
 * Takes a date off a store's holiday list. The id is matched together with
 * the seller, so another store's holiday id deletes nothing.
 */
final class RemoveStoreHolidayAction
{
    public function handle(Seller $seller, int $holidayId): bool
    {
        return SellerHoliday::query()
            ->where('seller_id', $seller->getKey())
            ->whereKey($holidayId)
            ->delete() > 0;
    }
}
