<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Booking\Concerns\RefusesSlotClashes;
use App\Actions\Booking\Data\SlotPlan;
use App\Booking\ClockTime;
use App\Booking\SlotBookings;
use App\Booking\SlotResolver;
use App\Exceptions\BookingBlockedException;
use App\Models\ProviderSlot;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Adds one slot to one date, beside the slots it already has. */
final class AddProviderSlotAction
{
    use RefusesSlotClashes;

    public function __construct(
        private readonly SlotResolver $resolver,
        private readonly SlotBookings $bookings,
    ) {}

    public function handle(int $sellerId, CarbonImmutable $day, string $time, int|string $minutes, int|string $capacity): ProviderSlot
    {
        $today = IstDate::today();

        if ($day < $today || $day > $today->addDays(SlotPlan::MAX_AHEAD_DAYS)) {
            throw new BookingBlockedException('Choose a date from today up to one year ahead.', 'time');
        }

        if (! ClockTime::isValid($time)) {
            throw new BookingBlockedException('Enter the start time.', 'time');
        }

        if (($error = SlotPlan::intervalError($minutes)) !== null) {
            throw new BookingBlockedException($error, 'minutes');
        }

        if (($error = SlotPlan::capacityError($capacity)) !== null) {
            throw new BookingBlockedException($error, 'capacity');
        }

        $date = $day->format('Y-m-d');
        $this->refusePastMidnight($time, (int) $minutes);
        $this->refusePassed($date, $time);

        return DB::transaction(function () use ($sellerId, $day, $date, $time, $minutes, $capacity): ProviderSlot {
            DB::table('sellers')->where('id', $sellerId)->lockForUpdate()->first();
            $this->refuseClash($this->resolver->on($sellerId, $day), $time, (int) $minutes, $date);

            $slot = new ProviderSlot([
                'seller_id' => $sellerId, 'weekday' => $day->isoWeekday(), 'slot_date' => $date,
                'starts_at' => $time.':00', 'duration_minutes' => (int) $minutes, 'capacity' => (int) $capacity,
            ]);
            // A long job may already run through this time.
            $this->refuseBelowBooked($slot, $day, (int) $capacity);
            $slot->save();

            return $slot;
        });
    }
}
