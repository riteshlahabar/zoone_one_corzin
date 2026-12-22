<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\SellerHoliday;
use App\Models\TableBookingClosure;
use App\Models\TableBookingSetting;
use App\Repositories\Contracts\TableBookingSetupRepositoryContract;
use App\Support\IstDate;
use App\TableBooking\TableBookingSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class TableBookingSetupRepository implements TableBookingSetupRepositoryContract
{
    public function settings(int $sellerId): TableBookingSettings
    {
        return TableBookingSettings::fromRow(TableBookingSetting::query()->where('seller_id', $sellerId)->first());
    }

    public function isClosedOn(int $sellerId, CarbonImmutable $day): bool
    {
        return $this->closedDatesBetween($sellerId, $day, $day) !== [];
    }

    public function closedDatesBetween(int $sellerId, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $range = [$from->format('Y-m-d'), $to->format('Y-m-d')];
        $dates = TableBookingClosure::query()->where('seller_id', $sellerId)->whereDate('closed_on', '>=', $range[0])->whereDate('closed_on', '<=', $range[1])->pluck('closed_on')
            ->concat(SellerHoliday::query()->where('seller_id', $sellerId)->whereDate('closed_on', '>=', $range[0])->whereDate('closed_on', '<=', $range[1])->pluck('closed_on'));

        return $dates->map(fn ($date): string => substr((string) $date, 0, 10))->unique()->sort()->values()->all();
    }

    public function findClosure(int $sellerId, CarbonImmutable $day): ?TableBookingClosure
    {
        return TableBookingClosure::query()->where('seller_id', $sellerId)->whereDate('closed_on', $day->format('Y-m-d'))->first();
    }

    public function upcomingClosures(int $sellerId): Collection
    {
        return TableBookingClosure::query()->where('seller_id', $sellerId)
            ->whereDate('closed_on', '>=', IstDate::today()->format('Y-m-d'))
            ->orderBy('closed_on')->get();
    }
}
