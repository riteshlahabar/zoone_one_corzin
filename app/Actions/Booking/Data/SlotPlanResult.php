<?php

declare(strict_types=1);

namespace App\Actions\Booking\Data;

use App\Booking\TakenDate;
use App\Booking\TakenDates;
use Carbon\CarbonImmutable;

/** What CreateProviderSlotsAction did with a plan. */
final readonly class SlotPlanResult
{
    /** @param list<TakenDate> $taken left out: they already have slots */
    public function __construct(
        public int $created,
        /** Start times of today that are already over. */
        public int $passed,
        public array $taken,
        /** First date the new slots are for. */
        public CarbonImmutable $first,
    ) {}

    public function message(): string
    {
        $slots = static fn (int $n): string => $n.' '.($n === 1 ? 'slot' : 'slots');

        return implode(' ', array_filter([
            $this->created > 0 ? $slots($this->created).' created.' : 'No slots created.',
            $this->taken !== [] ? 'Skipped, they already have slots: '.TakenDates::names($this->taken).'.' : null,
            $this->passed > 0 ? $slots($this->passed).' skipped: that time today is over.' : null,
        ]));
    }
}
