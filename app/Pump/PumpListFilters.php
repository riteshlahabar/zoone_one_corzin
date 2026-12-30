<?php

declare(strict_types=1);

namespace App\Pump;

use App\Enums\PumpFuelFamily;

/** What a customer asked of the list of petrol pumps. A pump must have every fuel and facility asked for. */
final readonly class PumpListFilters
{
    /**
     * @param  list<PumpFuelFamily>  $fuels
     * @param  list<PumpFacilityFilter>  $facilities
     * @param  string  $area  the one chosen in the search panel
     * @param  list<string>  $areas  any one of them will do
     * @param  bool  $allDay  open 24 hours, every day
     * @param  bool  $verified  approved stores only
     */
    public function __construct(
        public string $search = '',
        public array $fuels = [],
        public array $facilities = [],
        public string $area = '',
        public array $areas = [],
        public bool $allDay = false,
        public bool $verified = false,
    ) {}

    public function isEmpty(): bool
    {
        return trim($this->search) === '' && $this->fuels === [] && $this->facilities === []
            && $this->area === '' && $this->areas === [] && ! $this->allDay && ! $this->verified;
    }

    public function covers(PumpSpot $spot): bool
    {
        return ($this->area === '' || $spot->isIn($this->area))
            && ($this->areas === [] || collect($this->areas)->contains(fn (string $area): bool => $spot->isIn($area)));
    }
}
