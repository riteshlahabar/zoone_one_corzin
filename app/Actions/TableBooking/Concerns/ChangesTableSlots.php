<?php

declare(strict_types=1);

namespace App\Actions\TableBooking\Concerns;

use App\Exceptions\TableBookingRefusedException;
use App\Models\TableBookingSlot;
use App\Support\IstDate;
use App\TableBooking\TableSlotBookings;
use App\TableBooking\TableSlotResolver;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * What every change to one table slot shares, as for service slots: the
 * store row is locked, and the slot is looked up among that store's own
 * slots of the shown date, so another store's id finds nothing.
 */
trait ChangesTableSlots
{
    public function __construct(
        private readonly TableSlotResolver $resolver,
        private readonly TableSlotBookings $bookings,
    ) {}

    /**
     * Runs a change while the store's row is locked.
     *
     * @template T
     *
     * @param  Closure(): T  $change
     * @return T
     */
    private function locked(int $sellerId, Closure $change): mixed
    {
        return DB::transaction(function () use ($sellerId, $change): mixed {
            DB::table('sellers')->where('id', $sellerId)->lockForUpdate()->first();

            return $change();
        });
    }

    /**
     * @template T
     *
     * @param  Closure(TableBookingSlot): T  $change
     * @return T
     */
    private function change(int $sellerId, int $slotId, CarbonImmutable $day, Closure $change): mixed
    {
        return $this->locked($sellerId, function () use ($sellerId, $slotId, $day, $change): mixed {
            $slot = $day < IstDate::today()
                ? null
                : $this->resolver->on($sellerId, $day)->firstWhere('id', $slotId);

            return $change($slot ?? throw new TableBookingRefusedException('That slot no longer exists.', 'slot'));
        });
    }

    /** The row to change for one date only: a repeating slot gets its own row for it. */
    private function rowForDate(TableBookingSlot $slot, CarbonImmutable $day): TableBookingSlot
    {
        if (! $slot->repeats()) {
            return $slot;
        }

        return new TableBookingSlot([
            ...$slot->only(['seller_id', 'weekday', 'starts_at', 'duration_minutes', 'tables', 'allows_table_only', 'allows_food_now', 'is_active']),
            'slot_date' => $day->format('Y-m-d'),
            'replaces_slot_id' => $slot->id,
        ]);
    }

    /** @param  ?CarbonImmutable  $day  null for every date of a repeating slot */
    private function refuseWhenBooked(TableBookingSlot $slot, ?CarbonImmutable $day, string $advice): void
    {
        $this->refuseBooked($this->bookings->count((int) $slot->seller_id, $slot, $day), $advice);
    }

    private function refuseBooked(int $count, string $advice): void
    {
        if ($count > 0) {
            $bookings = $count.' '.($count === 1 ? 'booking' : 'bookings');

            throw new TableBookingRefusedException("This slot has {$bookings} still to come. {$advice}", 'slot');
        }
    }
}
