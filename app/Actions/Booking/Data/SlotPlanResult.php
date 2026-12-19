<?php

declare(strict_types=1);

namespace App\Actions\Booking\Data;

/** What CreateProviderSlotsAction did with a plan. */
final readonly class SlotPlanResult
{
    public function __construct(
        public int $created,
        /** The provider already has a slot at that start time. */
        public int $duplicates,
        /** Start times of today that are already over. */
        public int $passed,
    ) {}

    public function message(): string
    {
        $slots = static fn (int $n): string => $n.' '.($n === 1 ? 'slot' : 'slots');

        return implode(' ', array_filter([
            $this->created > 0 ? $slots($this->created).' created.' : 'No slots created.',
            $this->duplicates > 0 ? $slots($this->duplicates).' skipped: you already have that start time.' : null,
            $this->passed > 0 ? $slots($this->passed).' skipped: that time today is over.' : null,
        ]));
    }
}
