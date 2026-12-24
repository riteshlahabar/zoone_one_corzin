<?php

declare(strict_types=1);

namespace App\TableBooking;

use App\Booking\StoredTime;
use App\Models\DiningTable;
use App\Models\TableBooking;
use App\Models\TableBookingSlot;
use App\Models\TableWalkIn;
use App\Repositories\Contracts\DiningTableRepositoryContract;
use App\Repositories\Contracts\TableBookingRepositoryContract;
use App\Repositories\Contracts\TableBookingSetupRepositoryContract;
use App\Repositories\Contracts\TableWalkInRepositoryContract;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Which time slots a party can still book on a day, and the table each gives.
 * A slot is offered while fewer bookings stand on it than it has tables and
 * an active table that seats the party is not held in the slot's time: the
 * smallest one is named, and the taken ones, for a customer who chooses
 * (TableChooser). A walk-in takes its table, and one of the slot's tables,
 * as a booking does. Past slots, switched-off slots and closed dates are not
 * offered. The actions ask again under a lock on the store (ClaimsATable).
 */
final class TableCalendar
{
    public function __construct(
        private readonly DiningTableRepositoryContract $tables,
        private readonly TableBookingRepositoryContract $bookings,
        private readonly TableWalkInRepositoryContract $walkIns,
        private readonly TableBookingSetupRepositoryContract $setup,
        private readonly TableSlotResolver $slots,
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

        $slots = $this->setup->isClosedOn($sellerId, $day) ? collect() : $this->slots->openOn($sellerId, $day);

        if ($slots->isEmpty()) {
            return TableAvailability::none('The restaurant takes no table bookings on '.IstDate::date($day).'. Please choose another date.', 'date');
        }

        $slots = $slots->map(fn (TableBookingSlot $slot): array => [
            'slot' => $slot,
            'start' => $start = $day->setTimeFromTimeString($slot->startLabel()),
            'end' => $start->addMinutes($slot->duration_minutes),
        ])->filter(fn (array $slot): bool => $slot['start'] > IstDate::now())->values();

        if ($slots->isEmpty()) {
            return TableAvailability::none('Booking times for '.IstDate::date($day).' are over. Please choose another date.', 'date');
        }

        $times = $this->freeTimes($sellerId, $slots, $tables->filter(fn (DiningTable $t): bool => $t->seats >= $guests), $ignoreBookingId);

        return $times === []
            ? TableAvailability::none("No table for {$guests} ".($guests === 1 ? 'guest' : 'guests').' is free on '.IstDate::date($day).'. Please try another date.', 'date')
            : TableAvailability::of($times);
    }

    /**
     * @param  Collection<int, array{slot: TableBookingSlot, start: CarbonImmutable, end: CarbonImmutable}>  $slots  earliest first
     * @param  Collection<int, DiningTable>  $tables  smallest first
     * @return array<string, array{start: CarbonImmutable, end: CarbonImmutable, table: DiningTable, taken: list<int>, slot: TableBookingSlot}>
     */
    private function freeTimes(int $sellerId, Collection $slots, Collection $tables, ?int $ignoreBookingId): array
    {
        $from = StoredTime::of($slots->first()['start']);
        $to = StoredTime::of($slots->max('end'));
        $held = $this->bookings->holding($sellerId, $from, $to, $ignoreBookingId)->toBase();
        $walkIns = $this->walkIns->holding($sellerId, $from, $to);
        $times = [];

        foreach ($slots as ['slot' => $slot, 'start' => $start, 'end' => $end]) {
            $overlaps = fn (TableBooking|TableWalkIn $hold): bool => $hold->starts_at < $end && $hold->ends_at > $start;
            $seated = $walkIns->filter($overlaps);
            $booked = $held->filter(fn (TableBooking $booking): bool => $booking->starts_at->equalTo($start))->count();

            if ($booked + $seated->count() >= $slot->tables) {
                continue;
            }

            $taken = $held->filter($overlaps)->concat($seated)->map(fn (TableBooking|TableWalkIn $hold): int => (int) $hold->dining_table_id)->values()->all();
            $table = $tables->first(fn (DiningTable $table): bool => ! in_array((int) $table->id, $taken, true));

            if ($table !== null) {
                $times[$start->format('H:i')] = ['start' => $start, 'end' => $end, 'table' => $table, 'taken' => $taken, 'slot' => $slot];
            }
        }

        return $times;
    }
}
