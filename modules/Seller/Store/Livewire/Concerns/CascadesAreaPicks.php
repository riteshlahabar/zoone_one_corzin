<?php

declare(strict_types=1);

namespace Modules\Seller\Store\Livewire\Concerns;

use App\Enums\CoverageLevel;
use App\Models\SellerCoverage;
use App\Support\IndianStates;

/**
 * Delivery Areas: the State → City → Pincode ticks, and what one tick does to
 * the others.
 *
 * A ticked state covers all its cities ("All") until the seller ticks some of
 * them; a ticked city covers all its pincodes until they tick some of those.
 * "All" and single picks of one state (or city) never stand together: the
 * newer one wins. Unticking a state drops its cities and pincodes; unticking
 * a city drops its pincodes.
 *
 * A city is held as "State|City" and a pincode as "State|City|Pincode", so a
 * pick knows where it belongs without asking the database. Saved, a state on
 * All is a state row, a city on All a city row, and a picked pincode a
 * pincode row (SalesCoverage::save()).
 */
trait CascadesAreaPicks
{
    /** @var list<string> ticked states */
    public array $states = [];

    /** @var list<string> ticked states with All their cities */
    public array $allCities = [];

    /** @var list<string> "State|City": cities ticked in a state that is not on All */
    public array $cities = [];

    /** @var list<string> "State|City": ticked cities with All their pincodes */
    public array $allPincodes = [];

    /** @var list<string> "State|City|Pincode": pincodes ticked in a city that is not on All */
    public array $pincodes = [];

    /** @var array{states: list<string>, cities: list<string>} the ticks before this change; per request only */
    private array $ticksBefore = ['states' => [], 'cities' => []];

    public function updatingCascadesAreaPicks(string $path): void
    {
        $this->ticksBefore = ['states' => $this->states, 'cities' => $this->cities];
    }

    public function updatedCascadesAreaPicks(string $path): void
    {
        $field = explode('.', $path)[0];

        if (! in_array($field, ['states', 'allCities', 'cities', 'allPincodes', 'pincodes'], true)) {
            return;
        }

        // A newly ticked state starts on All its cities, a newly ticked city on All its pincodes.
        if ($field === 'states') {
            $this->allCities = [...$this->allCities, ...array_diff($this->listed($this->states), $this->ticksBefore['states'])];
        } elseif ($field === 'cities') {
            $this->allPincodes = [...$this->allPincodes, ...array_diff($this->listed($this->cities), $this->ticksBefore['cities'])];
        }

        $this->tidyPicks($field);
    }

    /** The "All" tick at the top of a dropdown: all of it, or none when all was ticked. */
    public function tickAll(string $field): void
    {
        if ($field === 'states') {
            $added = array_values(array_diff(IndianStates::ALL, $this->states));
            $this->states = $added === [] ? [] : IndianStates::ALL;
            $this->allCities = [...$this->allCities, ...$added];
        } elseif ($field === 'cities') {
            $this->allCities = $this->states !== [] && array_diff($this->states, $this->allCities) === [] ? [] : $this->states;
        } elseif ($field === 'pincodes') {
            $this->allPincodes = $this->cities !== [] && array_diff($this->cities, $this->allPincodes) === [] ? [] : $this->cities;
        } else {
            return;
        }

        $this->tidyPicks($field === 'states' ? 'states' : 'all');
    }

    /**
     * Saved rows back as ticks. A pincode is placed where the list puts it now
     * (`$places`), else where it was saved. A wider row wins over a narrower
     * one of the same place, which it already covers.
     *
     * @param  iterable<SellerCoverage>  $rows
     * @param  array<string, array{state: string, city: string}>  $places
     */
    private function loadPicks(iterable $rows, array $places): void
    {
        foreach ($rows as $row) {
            $place = $row->level === CoverageLevel::Pincode ? $places[(string) $row->pincode] ?? null : null;
            $state = $place['state'] ?? (string) $row->state;
            $city = $state.'|'.($place['city'] ?? $row->city);
            $this->states[] = $state;

            match ($row->level) {
                CoverageLevel::State => $this->allCities[] = $state,
                CoverageLevel::City => $this->allPincodes[] = $this->cities[] = $city,
                CoverageLevel::Pincode => $this->pincodes[] = ($this->cities[] = $city).'|'.$row->pincode,
            };
        }

        $this->tidyPicks('saved');
    }

    /** Keeps the five lists in step; `$changed` is the one the seller just changed. */
    private function tidyPicks(string $changed): void
    {
        $this->states = $this->listed($this->states);
        $states = array_flip($this->states);
        $this->allCities = $this->picksIn($this->allCities, $states);
        $this->cities = $this->picksIn($this->cities, $states, true);

        if ($changed === 'cities') {
            $this->allCities = $this->picksIn($this->allCities, $this->parents($this->cities), false, false);
        } else {
            $this->cities = $this->picksIn($this->cities, array_flip($this->allCities), true, false);
        }

        $cities = array_flip($this->cities);
        $this->allPincodes = $this->picksIn($this->allPincodes, $cities);
        $this->pincodes = $this->picksIn($this->pincodes, $cities, true);

        if ($changed === 'pincodes') {
            $this->allPincodes = $this->picksIn($this->allPincodes, $this->parents($this->pincodes), false, false);
        } else {
            $this->pincodes = $this->picksIn($this->pincodes, array_flip($this->allPincodes), true, false);
        }
    }

    /**
     * The keys that are (or, with `$in` false, are not) in `$set`; with
     * `$byParent`, each key's parent ("State" of "State|City") is looked up.
     *
     * @param  list<string>  $keys
     * @param  array<array-key, int>  $set
     * @return list<string>
     */
    private function picksIn(array $keys, array $set, bool $byParent = false, bool $in = true): array
    {
        return array_values(array_filter(
            $this->listed($keys),
            fn (string $key): bool => isset($set[$byParent ? self::parentOf($key) : $key]) === $in,
        ));
    }

    /**
     * @param  list<string>  $keys
     * @return array<string, int>
     */
    private function parents(array $keys): array
    {
        return array_flip(array_map(self::parentOf(...), $keys));
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return list<string>
     */
    private function listed(array $values): array
    {
        return array_values(array_unique(array_filter(
            array_map(fn (mixed $value): string => is_scalar($value) ? trim((string) $value) : '', $values),
            fn (string $value): bool => $value !== '',
        )));
    }

    /** "Maharashtra" of "Maharashtra|Pune", "Maharashtra|Pune" of "Maharashtra|Pune|411001". */
    private static function parentOf(string $key): string
    {
        $at = strrpos($key, '|');

        return $at === false ? '' : substr($key, 0, $at);
    }
}
