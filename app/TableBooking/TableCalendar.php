<?php

declare(strict_types=1);

namespace App\TableBooking;

use App\Booking\StoredTime;
use App\Models\DiningTable;
use App\Models\TableBooking;
use App\Repositories\Contracts\DiningTableRepositoryContract;
use App\Repositories\Contracts\TableBookingRepositoryContract;
use App\Repositories\Contracts\TableBookingSetupRepositoryContract;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Which tables are free, and when. A party gets the smallest active table
 * that seats it and has nothing else in the hold time. The actions ask again
 * under a lock on the store before they write (ClaimsATable).
 */
final class TableCalendar
{
    public function __construct(
        private readonly DiningTableRepositoryContract $tables,
        private readonly TableBookingRepositoryContract $bookings,
        private readonly TableBookingSetupRepositoryContract $setup,
    ) {}

    /** @param  ?int  $ignoreBookingId  the booking being moved: it does not stand in its own way */
    public function on(int $sellerId, CarbonImmutable $day, int $guests, ?int $ignoreBookingId = null): TableAvailability
    {
        $day = $day->setTimezone(IstDate::TIMEZONE)->startOfDay();
        $tables = $this->tables->activeForSeller($sellerId);
        $largest = (int) $tables->max('seats');

        if ($guests > $largest) {
            return TableAvailability::none(
                "No table here is big enough for {$guests} guests; the largest seats {$largest}. Please call the restaurant to arrange it.",
                'guests', callRestaurant: true,
            );
        }

        if ($day < IstDate::today() || $day > IstDate::today()->addDays(TableBookingSettings::HORIZON_DAYS)) {
            return TableAvailability::none('Choose a date from today up to '.TableBookingSettings::HORIZON_DAYS.' days ahead.', 'date');
        }

        $hold = $this->setup->settings($sellerId)->holdMinutes;
        $starts = $this->startsOn($sellerId, $day, $hold);

        if ($starts === []) {
            return TableAvailability::none('The restaurant takes no table bookings on '.IstDate::date($day).'. Please choose another date.', 'date');
        }

        $starts = array_values(array_filter($starts, fn (CarbonImmutable $start): bool => $start > IstDate::now()));

        if ($starts === []) {
            return TableAvailability::none('Booking times for today are over. Please choose another date.', 'date');
        }

        $times = $this->freeTimes($sellerId, $starts, $hold, $tables->filter(fn (DiningTable $t): bool => $t->seats >= $guests), $ignoreBookingId);

        return $times === []
            ? TableAvailability::none("No table for {$guests} ".($guests === 1 ? 'guest' : 'guests').' is free on '.IstDate::date($day).'. Please try another date.', 'date')
            : TableAvailability::of($times);
    }

    /** @return list<CarbonImmutable> every start the sessions of this day give, in order */
    private function startsOn(int $sellerId, CarbonImmutable $day, int $hold): array
    {
        if ($this->setup->isClosedOn($sellerId, $day)) {
            return [];
        }

        $starts = [];

        foreach ($this->setup->sessions($sellerId)->where('weekday', $day->isoWeekday()) as $session) {
            foreach (SessionTimes::starts($day, (string) $session->opens_at, (string) $session->closes_at, $hold) as $start) {
                $starts[$start->format('H:i')] = $start;
            }
        }

        ksort($starts);

        return array_values($starts);
    }

    /**
     * @param  non-empty-list<CarbonImmutable>  $starts
     * @param  Collection<int, DiningTable>  $tables  smallest first
     * @return array<string, array{start: CarbonImmutable, table: DiningTable}>
     */
    private function freeTimes(int $sellerId, array $starts, int $hold, Collection $tables, ?int $ignoreBookingId): array
    {
        $held = $this->bookings->holding(
            $sellerId, StoredTime::of($starts[0]), StoredTime::of(end($starts)->addMinutes($hold)), $ignoreBookingId,
        )->groupBy('dining_table_id');
        $times = [];

        foreach ($starts as $start) {
            $end = $start->addMinutes($hold);
            $table = $tables->first(fn (DiningTable $table): bool => ! $held->get($table->id, collect())
                ->contains(fn (TableBooking $booking): bool => $booking->starts_at < $end && $booking->ends_at > $start));

            if ($table !== null) {
                $times[$start->format('H:i')] = ['start' => $start, 'table' => $table];
            }
        }

        return $times;
    }
}
