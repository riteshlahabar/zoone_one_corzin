<?php

declare(strict_types=1);

namespace App\Repositories\Concerns;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * The SQL form of Seller::isOpenNow() for a query on sellers: the shutter,
 * no holiday today, and either today's window covers the clock or
 * yesterday's overnight window still does (and yesterday was no holiday).
 * App\Support\TradingHours is the PHP twin — change both together.
 */
trait FiltersOpenRightNow
{
    private function openRightNow(Builder $query, CarbonImmutable $now): void
    {
        $clock = $now->format('H:i:s');
        $today = $now->format('Y-m-d');
        $yesterday = $now->subDay();

        $query->where('is_open', true)
            ->whereDoesntHave('upcomingHolidays', fn (Builder $h) => $h->whereDate('closed_on', $today))
            ->where(function (Builder $window) use ($now, $clock, $yesterday): void {
                $window->whereHas('weeklyHours', function (Builder $day) use ($now, $clock): void {
                    $day->where('weekday', $now->isoWeekday())
                        ->where('is_closed', false)
                        ->where('opens_at', '<=', $clock)
                        ->where(function (Builder $end) use ($clock): void {
                            $end->whereColumn('opens_at', '>', 'closes_at')
                                ->orWhere('closes_at', '>=', $clock);
                        });
                })->orWhere(function (Builder $spill) use ($clock, $yesterday): void {
                    $spill->whereHas('weeklyHours', fn (Builder $day) => $day
                        ->where('weekday', $yesterday->isoWeekday())
                        ->where('is_closed', false)
                        ->whereColumn('opens_at', '>', 'closes_at')
                        ->where('closes_at', '>=', $clock))
                        ->whereDoesntHave('upcomingHolidays', fn (Builder $h) => $h
                            ->whereDate('closed_on', $yesterday->format('Y-m-d')));
                });
            });
    }
}
