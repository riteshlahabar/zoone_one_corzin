<?php

declare(strict_types=1);

namespace App\TableBooking;

use App\Support\IstDate;
use Carbon\CarbonImmutable;

/** One time slot of a TableDay. `open`: customers may book in it (switched on, and no closed date). */
final readonly class TableDaySlot
{
    public function __construct(
        public CarbonImmutable $start,
        public CarbonImmutable $end,
        public bool $open,
        public bool $over,
        public bool $now,
    ) {}

    /** "2026-12-24T13:10": the date with the time, so a page left open overnight names no slot of the new day. */
    public function key(): string
    {
        return IstDate::forInput($this->start, withTime: true);
    }

    public function startLabel(): string
    {
        return IstDate::time($this->start);
    }

    public function endLabel(): string
    {
        return IstDate::time($this->end);
    }
}
