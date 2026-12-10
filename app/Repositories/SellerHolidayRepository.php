<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\SellerHoliday;
use App\Repositories\Contracts\SellerHolidayRepositoryContract;
use App\Support\IstDate;
use Illuminate\Support\Collection;

final class SellerHolidayRepository implements SellerHolidayRepositoryContract
{
    public function upcomingForSeller(int $sellerId): Collection
    {
        return SellerHoliday::query()
            ->where('seller_id', $sellerId)
            ->whereDate('closed_on', '>=', IstDate::today()->format('Y-m-d'))
            ->orderBy('closed_on')
            ->get();
    }
}
