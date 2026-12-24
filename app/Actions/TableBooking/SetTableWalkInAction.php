<?php

declare(strict_types=1);

namespace App\Actions\TableBooking;

use App\Actions\TableBooking\Concerns\ClaimsATable;
use App\Booking\StoredTime;
use App\Enums\TableSlotState;
use App\Exceptions\TableBookingRefusedException;
use App\Models\DiningTable;
use App\Models\TableWalkIn;
use App\TableBooking\TableDay;
use App\TableBooking\TableDayReader;
use App\TableBooking\TableDaySlot;
use Illuminate\Support\Facades\DB;

/**
 * Guests without a booking sat down at a table for one slot of today, or left
 * it. The day is read again under the store lock an online booking takes, so
 * the two cannot get one table at once. Only a free slot can be taken, and
 * only a walk-in is ever given back here, never a booking. The table and the
 * slot are looked up among the store's own.
 */
final class SetTableWalkInAction
{
    use ClaimsATable;

    public function __construct(private readonly TableDayReader $reader) {}

    /** @param  string  $slotKey  TableDaySlot::key() */
    public function handle(int $sellerId, int $tableId, string $slotKey, bool $seated): void
    {
        DB::transaction(function () use ($sellerId, $tableId, $slotKey, $seated): void {
            $this->lockStore($sellerId);
            $day = $this->reader->today($sellerId);
            $table = $day->tables->firstWhere('id', $tableId) ?? throw new TableBookingRefusedException('That table no longer exists.', 'table');
            $slot = $day->slotAt($slotKey) ?? throw new TableBookingRefusedException('That slot is not one of today\'s slots any more.', 'slot');

            if ($slot->over) {
                throw new TableBookingRefusedException("The {$slot->startLabel()} slot is over.", 'slot');
            }

            $seated ? $this->seat($sellerId, $day, $table, $slot) : $this->free($day, $table, $slot);
        });
    }

    private function seat(int $sellerId, TableDay $day, DiningTable $table, TableDaySlot $slot): void
    {
        $refusal = match ($day->state($table, $slot)) {
            TableSlotState::Free => null,
            TableSlotState::Booked => "{$table->name} is already booked at {$slot->startLabel()}.",
            TableSlotState::WalkIn => "{$table->name} already has a walk-in at {$slot->startLabel()}.",
            TableSlotState::Closed => $table->is_active ? "The {$slot->startLabel()} slot is closed." : "{$table->name} is closed. Open it first.",
        };

        if ($refusal !== null) {
            throw new TableBookingRefusedException($refusal, 'slot');
        }

        TableWalkIn::query()->create([
            'seller_id' => $sellerId,
            'dining_table_id' => $table->id,
            'starts_at' => StoredTime::of($slot->start),
            'ends_at' => StoredTime::of($slot->end),
        ]);
    }

    private function free(TableDay $day, DiningTable $table, TableDaySlot $slot): void
    {
        if ($day->state($table, $slot) === TableSlotState::Booked) {
            throw new TableBookingRefusedException("{$table->name} is booked online at {$slot->startLabel()}. It cannot be freed here.", 'slot');
        }

        $day->walkIns($table, $slot)->each(fn (TableWalkIn $walkIn): ?bool => $walkIn->delete());
    }
}
