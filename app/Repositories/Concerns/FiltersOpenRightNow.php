<?php

declare(strict_types=1);

namespace App\Repositories\Concerns;

use Carbon\CarbonImmutable;
use Closure;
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
        $holidayOn = fn (string $date): Closure => fn (Builder $h) => $h->whereDate('closed_on', $date);

        $query->where('is_open', true)
            ->whereDoesntHave('upcomingHolidays', $holidayOn($now->format('Y-m-d')));

        $this->withinWeeklyHours($query, $now, fn (Builder $spill) => $spill
            ->whereDoesntHave('upcomingHolidays', $holidayOn($now->subDay()->format('Y-m-d'))));
    }

    /**
     * The hours alone, for any model with `weeklyHours`; no rows is not open.
     *
     * @param  ?Closure(Builder): mixed  $spillWhen  what else yesterday's overnight window needs
     */
    private function withinWeeklyHours(Builder $query, CarbonImmutable $now, ?Closure $spillWhen = null): void
    {
        $clock = $now->format('H:i:s');
        $yesterday = $now->subDay();

        $query->where(function (Builder $window) use ($now, $clock, $yesterday, $spillWhen): void {
            $window->whereHas('weeklyHours', function (Builder $day) use ($now, $clock): void {
                $day->where('weekday', $now->isoWeekday())
                    ->where('is_closed', false)
                    ->where('opens_at', '<=', $clock)
                    ->where(function (Builder $end) use ($clock): void {
                        $end->whereColumn('opens_at', '>', 'closes_at')
                            ->orWhere('closes_at', '>=', $clock);
                    });
            })->orWhere(function (Builder $spill) use ($clock, $yesterday, $spillWhen): void {
                $spill->whereHas('weeklyHours', fn (Builder $day) => $day
                    ->where('weekday', $yesterday->isoWeekday())
                    ->where('is_closed', false)
                    ->whereColumn('opens_at', '>', 'closes_at')
                    ->where('closes_at', '>=', $clock))
                    ->when($spillWhen !== null, $spillWhen);
            });
        });
    }
}
