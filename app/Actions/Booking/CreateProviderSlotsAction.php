<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Booking\Data\SlotPlan;
use App\Actions\Booking\Data\SlotPlanResult;
use App\Booking\TakenDates;
use App\Exceptions\BookingBlockedException;
use App\Models\ProviderSlot;
use App\Support\IstDate;
use Illuminate\Support\Facades\DB;

/**
 * Makes the slots of a plan for one provider. A date that already has slots
 * (or, repeating, its weekday) is left out and named; when nothing else is
 * left the plan is refused.
 */
final class CreateProviderSlotsAction
{
    public function __construct(private readonly TakenDates $taken) {}

    public function handle(int $sellerId, SlotPlan $plan): SlotPlanResult
    {
        return DB::transaction(function () use ($sellerId, $plan): SlotPlanResult {
            // Serialises slot changes and bookings of this provider.
            DB::table('sellers')->where('id', $sellerId)->lockForUpdate()->first();

            $taken = $this->taken->of($sellerId, $plan);
            $days = TakenDates::free($plan, $taken);

            if ($days === []) {
                throw new BookingBlockedException('You already created slots for '.TakenDates::names($taken).'.', 'from');
            }

            $now = IstDate::now()->format('Y-m-d H:i');
            $rows = [];
            $passed = 0;

            foreach ($days as $day) {
                $dates = $plan->weekly
                    ? ['slot_date' => null, 'starts_on' => $plan->from->format('Y-m-d'), 'ends_on' => $plan->to?->format('Y-m-d')]
                    : ['slot_date' => $day->format('Y-m-d'), 'starts_on' => null, 'ends_on' => null];

                foreach ($plan->times as $time) {
                    if (! $plan->weekly && $now >= $dates['slot_date'].' '.$time) {
                        $passed++;
                    } else {
                        $rows[] = $this->row($sellerId, $plan, $day->isoWeekday(), $time, $dates);
                    }
                }
            }

            foreach (array_chunk($rows, 200) as $chunk) {
                ProviderSlot::query()->insert($chunk);
            }

            return new SlotPlanResult(count($rows), $passed, $taken, $days[0]);
        });
    }

    /** @param array<string, ?string> $dates */
    private function row(int $sellerId, SlotPlan $plan, int $weekday, string $time, array $dates): array
    {
        $now = now();

        return [
            'seller_id' => $sellerId,
            'weekday' => $weekday,
            'starts_at' => $time.':00',
            'duration_minutes' => $plan->interval,
            'capacity' => $plan->capacity,
            ...$dates,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }
}
