<?php

declare(strict_types=1);

namespace App\Actions\Booking\Concerns;

use App\Booking\SlotBookings;
use App\Booking\SlotResolver;
use App\Exceptions\BookingBlockedException;
use App\Models\ProviderSlot;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * What every change to one slot shares: the provider's row is locked, and the
 * slot is looked up among that provider's own slots of the shown date, so
 * another store's id, or a date the slot is not on, finds nothing.
 */
trait ChangesProviderSlots
{
    public function __construct(
        private readonly SlotResolver $resolver,
        private readonly SlotBookings $bookings,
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
     * @param  Closure(ProviderSlot): T  $change
     * @return T
     */
    private function change(int $sellerId, int $slotId, CarbonImmutable $day, Closure $change): mixed
    {
        return $this->locked($sellerId, function () use ($sellerId, $slotId, $day, $change): mixed {
            $slot = $day < IstDate::today()
                ? null
                : $this->resolver->on($sellerId, $day)->firstWhere('id', $slotId);

            return $change($slot ?? throw new BookingBlockedException('That slot no longer exists.', 'slot'));
        });
    }

    /** The row to change for one date only: a repeating slot gets its own row for it. */
    private function rowForDate(ProviderSlot $slot, CarbonImmutable $day): ProviderSlot
    {
        if (! $slot->repeats()) {
            return $slot;
        }

        return new ProviderSlot([
            ...$slot->only(['seller_id', 'weekday', 'starts_at', 'duration_minutes', 'capacity', 'is_active']),
            'slot_date' => $day->format('Y-m-d'),
            'replaces_slot_id' => $slot->id,
        ]);
    }

    /** @param ?CarbonImmutable $day null for every date of a repeating slot */
    private function refuseWhenBooked(ProviderSlot $slot, ?CarbonImmutable $day, string $advice): void
    {
        $this->refuseBooked($this->bookings->count((int) $slot->seller_id, $slot, $day), $advice);
    }

    private function refuseBooked(int $count, string $advice): void
    {
        if ($count > 0) {
            $bookings = $count.' '.($count === 1 ? 'booking or move request' : 'bookings or move requests');

            throw new BookingBlockedException("This slot has {$bookings}. {$advice}", 'slot');
        }
    }
}
