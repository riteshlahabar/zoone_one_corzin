<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use Illuminate\Support\Collection;

/** A store's closed dates. Writes go through Add/RemoveStoreHolidayAction. */
interface SellerHolidayRepositoryContract
{
    /** Today and later (IST), soonest first. */
    public function upcomingForSeller(int $sellerId): Collection;
}
