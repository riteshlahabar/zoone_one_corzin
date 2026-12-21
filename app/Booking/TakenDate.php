<?php

declare(strict_types=1);

namespace App\Booking;

use App\Support\IstDate;
use Carbon\CarbonImmutable;

/** A date, or with $weekly a weekday from that date on, that already has slots. */
final readonly class TakenDate
{
    public function __construct(
        /** The date to open for editing: the first one with slots. */
        public CarbonImmutable $date,
        public bool $weekly = false,
        /** Last date of the repeating slots, if they end. */
        public ?CarbonImmutable $until = null,
    ) {}

    /** The date, or "every Monday from" it. */
    public function label(): string
    {
        if (! $this->weekly) {
            return IstDate::date($this->date);
        }

        return 'every '.$this->date->format('l').' from '.IstDate::date($this->date)
            .($this->until === null ? '' : ' to '.IstDate::date($this->until));
    }
}
