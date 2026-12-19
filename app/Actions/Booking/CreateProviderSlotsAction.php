<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\Booking\Data\SlotPlan;
use App\Actions\Booking\Data\SlotPlanResult;
use App\Booking\SlotResolver;
use App\Models\ProviderSlot;
use App\Repositories\Contracts\ProviderSlotRepositoryContract;
use App\Support\IstDate;
use Illuminate\Support\Facades\DB;

/**
 * Makes the slots of a plan for one provider. A start time the provider
 * already has on that date (or, repeating, in that period) is skipped and
 * counted, so no date ever holds one start time twice.
 */
final class CreateProviderSlotsAction
{
    public function __construct(
        private readonly SlotResolver $resolver,
        private readonly ProviderSlotRepositoryContract $slots,
    ) {}

    public function handle(int $sellerId, SlotPlan $plan): SlotPlanResult
    {
        return DB::transaction(function () use ($sellerId, $plan): SlotPlanResult {
            // Serialises slot changes and bookings of this provider.
            DB::table('sellers')->where('id', $sellerId)->lockForUpdate()->first();

            return $plan->weekly ? $this->weekly($sellerId, $plan) : $this->dated($sellerId, $plan);
        });
    }

    private function dated(int $sellerId, SlotPlan $plan): SlotPlanResult
    {
        $now = IstDate::now();
        $existing = $this->resolver->between($sellerId, $plan->from, $plan->to);
        $rows = [];
        $duplicates = $passed = 0;

        foreach ($plan->dates() as $day) {
            $date = $day->format('Y-m-d');
            $taken = $existing[$date]->map(fn (ProviderSlot $slot): string => $slot->startLabel())->all();

            foreach ($plan->times as $time) {
                if ($date.' '.$time <= $now->format('Y-m-d H:i')) {
                    $passed++;
                } elseif (in_array($time, $taken, true)) {
                    $duplicates++;
                } else {
                    $rows[] = $this->row($sellerId, $plan, $day->isoWeekday(), $time, ['slot_date' => $date]);
                }
            }
        }

        $this->insert($rows);

        return new SlotPlanResult(count($rows), $duplicates, $passed);
    }

    private function weekly(int $sellerId, SlotPlan $plan): SlotPlanResult
    {
        $from = $plan->from->format('Y-m-d');
        $to = $plan->to?->format('Y-m-d');
        $rows = [];
        $duplicates = 0;

        foreach ($plan->dates() as $day) {
            foreach ($plan->times as $time) {
                if ($this->slots->repeatingExists($sellerId, $day->isoWeekday(), $time, $from, $to)) {
                    $duplicates++;
                } else {
                    $rows[] = $this->row($sellerId, $plan, $day->isoWeekday(), $time, ['starts_on' => $from, 'ends_on' => $to]);
                }
            }
        }

        $this->insert($rows);

        return new SlotPlanResult(count($rows), $duplicates, 0);
    }

    /** @param array<string, ?string> $dates */
    private function row(int $sellerId, SlotPlan $plan, int $weekday, string $time, array $dates): array
    {
        $now = now();

        return [
            'seller_id' => $sellerId,
            'weekday' => $weekday,
            'starts_at' => $time.':00',
            'capacity' => $plan->capacity,
            ...$dates,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    private function insert(array $rows): void
    {
        foreach (array_chunk($rows, 200) as $chunk) {
            ProviderSlot::query()->insert($chunk);
        }
    }
}
