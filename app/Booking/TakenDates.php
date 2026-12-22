<?php

declare(strict_types=1);

namespace App\Booking;

use App\Actions\Booking\Data\SlotPlan;
use App\Models\ProviderSlot;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Which dates of a plan already have slots, switched-off ones included: they
 * come back when switched on. A date is edited, never planned twice, so slots
 * cannot overlap. For a repeating plan one such date takes its whole weekday.
 */
final class TakenDates
{
    /** Taken dates named in a message; the rest are counted. */
    public const NAMED = 5;

    public function __construct(private readonly SlotResolver $resolver) {}

    /** @return list<TakenDate> */
    public function of(int $sellerId, SlotPlan $plan): array
    {
        // No slot can start its dates further ahead than the plans allow.
        $last = IstDate::today()->addDays(SlotPlan::MAX_AHEAD_DAYS);
        $days = collect($this->resolver->between($sellerId, $plan->from, $plan->to ?? $last))
            ->filter(fn (Collection $slots, string $date): bool => $slots->isNotEmpty()
                && in_array(self::day($date)->isoWeekday(), $plan->weekdays, true));

        if (! $plan->weekly) {
            return $days->keys()->map(fn (string $date): TakenDate => new TakenDate(self::day($date)))->all();
        }

        return $days->groupBy(fn (Collection $slots, string $date): int => self::day($date)->isoWeekday(), true)
            ->flatMap(fn (Collection $dates): array => self::ofWeekday($dates))
            ->values()
            ->all();
    }

    /**
     * The plan's dates that are left; for a repeating plan the first date of
     * each weekday that is left.
     *
     * @param  list<TakenDate>  $taken
     * @return list<CarbonImmutable>
     */
    public static function free(SlotPlan $plan, array $taken): array
    {
        $key = fn (CarbonImmutable $day): string => $day->format($plan->weekly ? 'N' : 'Y-m-d');
        $gone = array_map(fn (TakenDate $t): string => $key($t->date), $taken);

        return array_values(array_filter($plan->dates(), fn (CarbonImmutable $day): bool => ! in_array($key($day), $gone, true)));
    }

    /** @param list<TakenDate> $taken */
    public static function names(array $taken): string
    {
        $more = count($taken) - self::NAMED;

        return implode(', ', array_map(fn (TakenDate $t): string => $t->label(), array_slice($taken, 0, self::NAMED)))
            .($more > 0 ? " and {$more} more" : '');
    }

    /**
     * @param  Collection<string, Collection<int, ProviderSlot>>  $dates  of one weekday
     * @return list<TakenDate> one for repeating slots, else one per date
     */
    private static function ofWeekday(Collection $dates): array
    {
        $repeating = $dates->map(fn (Collection $slots): Collection => $slots->filter(fn (ProviderSlot $s): bool => $s->repeats()))
            ->filter(fn (Collection $slots): bool => $slots->isNotEmpty());

        if ($repeating->isEmpty()) {
            return $dates->keys()->map(fn (string $date): TakenDate => new TakenDate(self::day($date)))->all();
        }

        $ends = $repeating->flatten(1)->pluck('ends_on');

        return [new TakenDate(self::day($repeating->keys()->first()), true, $ends->contains(null) ? null : self::day($ends->max()))];
    }

    private static function day(string $date): CarbonImmutable
    {
        return IstDate::parseDate($date);
    }
}
