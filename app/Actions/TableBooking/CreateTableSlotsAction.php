<?php

declare(strict_types=1);

namespace App\Actions\TableBooking;

use App\Actions\TableBooking\Concerns\ClaimsATable;
use App\Actions\TableBooking\Data\TableSlotPlan;
use App\Actions\TableBooking\Data\TableSlotPlanResult;
use App\Exceptions\TableBookingRefusedException;
use App\Models\TableBookingSlot;
use App\Repositories\Contracts\DiningTableRepositoryContract;
use App\Support\IstDate;
use App\TableBooking\TableSlotClashes;
use App\TableBooking\TableSlotResolver;
use Illuminate\Support\Facades\DB;

/**
 * Makes the time slots of the slot form for one restaurant. The form is read
 * again under the store lock, against the tables switched on at that moment.
 * A slot that would overlap one the restaurant already has, on any of its
 * dates, refuses the whole plan and names that slot.
 */
final class CreateTableSlotsAction
{
    use ClaimsATable;

    public function __construct(
        private readonly TableSlotResolver $resolver,
        private readonly TableSlotClashes $clashes,
        private readonly DiningTableRepositoryContract $tables,
    ) {}

    /** @param  array<string, mixed>  $form  as the slot form sends it */
    public function handle(int $sellerId, array $form): TableSlotPlanResult
    {
        return DB::transaction(function () use ($sellerId, $form): TableSlotPlanResult {
            $this->lockStore($sellerId);
            $plan = TableSlotPlan::from($form, $this->tables->activeForSeller($sellerId)->count());
            [$rows, $passed] = $plan->weekly ? $this->weekly($sellerId, $plan) : $this->dated($sellerId, $plan);

            foreach (array_chunk($rows, 200) as $chunk) {
                TableBookingSlot::query()->insert($chunk);
            }

            return new TableSlotPlanResult(count($rows), $passed, $plan->dates()[0] ?? $plan->from);
        });
    }

    /** @return array{list<array<string, mixed>>, int} */
    private function dated(int $sellerId, TableSlotPlan $plan): array
    {
        $now = IstDate::now()->format('Y-m-d H:i');
        $existing = $this->resolver->between($sellerId, $plan->from, $plan->to);
        $rows = [];
        $passed = 0;

        foreach ($plan->dates() as $day) {
            $date = $day->format('Y-m-d');

            foreach ($plan->times as $time) {
                if ($date.' '.$time <= $now) {
                    $passed++;
                } else {
                    $this->refuse($this->clashes->onDate($existing[$date], $day, $time, $plan->length));
                    $rows[] = $this->row($sellerId, $plan, $day->isoWeekday(), $time, ['slot_date' => $date]);
                }
            }
        }

        return [$rows, $passed];
    }

    /** @return array{list<array<string, mixed>>, int} */
    private function weekly(int $sellerId, TableSlotPlan $plan): array
    {
        $from = $plan->from->format('Y-m-d');
        $to = $plan->to?->format('Y-m-d');
        $existing = $this->clashes->weekRows($sellerId, $from, $to);
        $rows = [];

        foreach ($plan->dates() as $day) {
            foreach ($plan->times as $time) {
                $this->refuse($this->clashes->everyWeek($existing, $day->isoWeekday(), $time, $plan->length));
                $rows[] = $this->row($sellerId, $plan, $day->isoWeekday(), $time, ['starts_on' => $from, 'ends_on' => $to]);
            }
        }

        return [$rows, 0];
    }

    private function refuse(?string $clash): void
    {
        if ($clash !== null) {
            throw new TableBookingRefusedException($clash, 'from_time');
        }
    }

    /** @param  array<string, ?string>  $dates */
    private function row(int $sellerId, TableSlotPlan $plan, int $weekday, string $time, array $dates): array
    {
        $now = now();

        return [
            'seller_id' => $sellerId,
            'weekday' => $weekday,
            'slot_date' => null,
            'starts_on' => null,
            'ends_on' => null,
            ...$dates,
            'starts_at' => $time.':00',
            'duration_minutes' => $plan->length,
            'tables' => $plan->tables,
            ...$plan->options,
            'is_active' => true,
            'is_removed' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }
}
