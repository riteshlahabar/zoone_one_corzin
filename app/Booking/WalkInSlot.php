<?php

declare(strict_types=1);

namespace App\Booking;

use App\Models\ServiceWalkIn;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * One time slot of a day with the places taken on it, as WalkInReader read
 * it. The time slots page draws the button by it and SetServiceWalkInAction
 * decides by it, so both follow one rule.
 */
final readonly class WalkInSlot
{
    /**
     * @param  int  $booked  places held by online bookings
     * @param  Collection<int, ServiceWalkIn>  $walkIns  that hold a place, the latest last
     */
    public function __construct(
        public CarbonImmutable $start,
        public CarbonImmutable $end,
        public bool $over,
        private bool $active,
        private int $capacity,
        private int $booked,
        public Collection $walkIns,
    ) {}

    /** Why it takes no walk-in now; null when it has a free place. */
    public function refusal(): ?string
    {
        return match (true) {
            $this->over => "The {$this->label()} slot is over.",
            ! $this->active => "The {$this->label()} slot is off. Switch it on first.",
            $this->booked + $this->walkIns->count() >= $this->capacity => "All places at {$this->label()} are taken.",
            default => null,
        };
    }

    /** Why no walk-in can be taken back; null when one can. A slot switched off since still gives its walk-ins back. */
    public function undoRefusal(): ?string
    {
        return match (true) {
            $this->over => "The {$this->label()} slot is over.",
            $this->walkIns->isEmpty() => "The {$this->label()} slot has no walk-in to undo.",
            default => null,
        };
    }

    public function label(): string
    {
        return IstDate::time($this->start);
    }
}
