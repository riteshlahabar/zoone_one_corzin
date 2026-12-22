<?php

declare(strict_types=1);

namespace App\Actions\TableBooking\Data;

use Carbon\CarbonImmutable;

/** What CreateTableSlotsAction did with a plan. */
final readonly class TableSlotPlanResult
{
    public function __construct(
        public int $created,
        /** Start times of today that are already over. */
        public int $passed,
        /** First date the plan is for. */
        public CarbonImmutable $first,
    ) {}

    public function message(): string
    {
        $slots = static fn (int $n): string => $n.' '.($n === 1 ? 'slot' : 'slots');

        return implode(' ', array_filter([
            $this->created > 0 ? $slots($this->created).' created.' : 'No slots created.',
            $this->passed > 0 ? $slots($this->passed).' skipped: that time today is over.' : null,
        ]));
    }
}
