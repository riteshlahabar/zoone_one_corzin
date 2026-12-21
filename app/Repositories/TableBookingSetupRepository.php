<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\SellerHoliday;
use App\Models\TableBookingClosure;
use App\Models\TableBookingSession;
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

    public function sessions(int $sellerId): Collection
    {
        return TableBookingSession::query()->where('seller_id', $sellerId)->orderBy('weekday')->orderBy('opens_at')->get();
    }

    public function isClosedOn(int $sellerId, CarbonImmutable $day): bool
    {
        return $this->findClosure($sellerId, $day) !== null
            || SellerHoliday::query()->where('seller_id', $sellerId)->whereDate('closed_on', $day->format('Y-m-d'))->exists();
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
