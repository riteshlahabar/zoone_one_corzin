<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Booking\SlotBookings;
use App\Booking\SlotResolver;
use App\Booking\StoredTime;
use App\Booking\WalkInReader;
use App\Booking\WalkInSlot;
use App\Exceptions\BookingBlockedException;
use App\Models\ServiceWalkIn;
use App\Support\IstDate;
use Illuminate\Support\Facades\DB;

/**
 * A customer without a booking took one place on a slot of today, or that is
 * taken back. The slot is read again under the store lock an online booking
 * takes, so the two cannot get the last place at once. It is looked up among
 * the store's own slots of today, and only a walk-in is ever given back here,
 * never a booking.
 */
final class SetServiceWalkInAction
{
    public function __construct(
        private readonly SlotResolver $resolver,
        private readonly SlotBookings $bookings,
        private readonly WalkInReader $reader,
    ) {}

    /**
     * @param  bool  $came  false takes the latest walk-in of the slot back
     * @return WalkInSlot the slot as it was before the change
     */
    public function handle(int $sellerId, int $slotId, bool $came): WalkInSlot
    {
        return DB::transaction(function () use ($sellerId, $slotId, $came): WalkInSlot {
            // Before any other read, or the counts could be older than the lock.
            DB::table('sellers')->where('id', $sellerId)->lockForUpdate()->first();

            $slot = $this->slotOfToday($sellerId, $slotId);
            $refusal = $came ? $slot->refusal() : $slot->undoRefusal();

            if ($refusal !== null) {
                throw new BookingBlockedException($refusal);
            }

            if ($came) {
                ServiceWalkIn::query()->create([
                    'seller_id' => $sellerId,
                    'starts_at' => StoredTime::of($slot->start),
                    'ends_at' => StoredTime::of($slot->end),
                ]);
            } else {
                $slot->walkIns->last()->delete();
            }

            return $slot;
        });
    }

    private function slotOfToday(int $sellerId, int $slotId): WalkInSlot
    {
        $today = IstDate::today();
        $slots = $this->resolver->on($sellerId, $today)->where('id', $slotId);

        return $this->reader->read($sellerId, $today, $slots, $this->bookings->between($sellerId, $today, $today))->get($slotId)
            ?? throw new BookingBlockedException("That slot is not one of today's slots any more.");
    }
}
