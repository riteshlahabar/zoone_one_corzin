<?php

declare(strict_types=1);

namespace App\TableBooking;

use App\Enums\TableSlotState;
use App\Models\DiningTable;
use App\Models\TableBooking;
use App\Models\TableWalkIn;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Every table of a restaurant in every time slot of today, as TableDayReader
 * read them. The seller's Table view draws it and SetTableWalkInAction decides
 * by it, so both follow one rule: a table is held by what overlaps the slot's
 * time, not only by what starts with it.
 */
final readonly class TableDay
{
    /**
     * @param  Collection<int, DiningTable>  $tables  by name, switched-off ones too
     * @param  Collection<int, TableDaySlot>  $slots  earliest first, switched-off ones too
     * @param  Collection<int, TableBooking>  $bookings  that hold a table
     * @param  Collection<int, TableBooking>  $finished  that held one until the visit was over
     * @param  Collection<int, TableWalkIn>  $walkIns
     */
    public function __construct(
        public CarbonImmutable $now,
        public bool $closedDate,
        public Collection $tables,
        public Collection $slots,
        private Collection $bookings,
        private Collection $finished,
        private Collection $walkIns,
    ) {}

    public function state(DiningTable $table, TableDaySlot $slot): TableSlotState
    {
        return $this->stateBetween($table, $slot->start, $slot->end, $slot->open, $slot->over);
    }

    /** In the running slot; between two slots, at this moment. */
    public function stateNow(DiningTable $table): TableSlotState
    {
        $slot = $this->slotNow();

        return $slot === null
            ? $this->stateBetween($table, $this->now, $this->now->addSecond(), ! $this->closedDate)
            : $this->state($table, $slot);
    }

    public function slotNow(): ?TableDaySlot
    {
        return $this->slots->first(fn (TableDaySlot $slot): bool => $slot->now);
    }

    public function slotAt(string $key): ?TableDaySlot
    {
        return $this->slots->first(fn (TableDaySlot $slot): bool => $slot->key() === $key);
    }

    /** @return Collection<int, TableWalkIn> the walk-ins that hold the table in the slot */
    public function walkIns(DiningTable $table, TableDaySlot $slot): Collection
    {
        return $this->walkIns->filter($this->holds($table, $slot->start, $slot->end))->values();
    }

    private function stateBetween(DiningTable $table, CarbonImmutable $start, CarbonImmutable $end, bool $open, bool $over = false): TableSlotState
    {
        $holds = $this->holds($table, $start, $end);

        return match (true) {
            $this->bookings->contains($holds) => TableSlotState::Booked,
            $this->walkIns->contains($holds) => TableSlotState::WalkIn,
            // A finished visit gave its table back, so it counts only once the slot is over.
            $over && $this->finished->contains($holds) => TableSlotState::Booked,
            $open && $table->is_active => TableSlotState::Free,
            default => TableSlotState::Closed,
        };
    }

    /** @return callable(TableBooking|TableWalkIn): bool */
    private function holds(DiningTable $table, CarbonImmutable $start, CarbonImmutable $end): callable
    {
        return fn (TableBooking|TableWalkIn $hold): bool => $hold->dining_table_id === $table->id
            && $hold->starts_at < $end && $hold->ends_at > $start;
    }
}
