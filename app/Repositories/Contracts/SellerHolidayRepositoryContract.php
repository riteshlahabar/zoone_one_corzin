<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\SellerHoliday;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** A store's closed dates. Writes go through Add/RemoveStoreHolidayAction. */
interface SellerHolidayRepositoryContract
{
    /** Today and later (IST), soonest first. */
    public function upcomingForSeller(int $sellerId): Collection;

    /** The first closed date from $from up to, not including, $before. */
    public function firstBetween(int $sellerId, CarbonImmutable $from, CarbonImmutable $before): ?SellerHoliday;
}
