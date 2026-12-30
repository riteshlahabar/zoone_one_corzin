<?php

declare(strict_types=1);

namespace Modules\Customer\Pump\Livewire;

use App\Enums\PumpFuelFamily;
use App\Pump\PumpFacilityFilter;
use App\Pump\PumpListFilters;
use App\Pump\PumpListing;
use App\Support\CustomerLocation;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Modules\Customer\Place\Support\NearbyNote;

/**
 * `/petrol-pumps` — the approved stores and the admin's places of type Petrol
 * Pump (PumpListing). The search panel is applied by its button, the checks and
 * tiles at once. Every value may come from the address bar, so one that is not
 * offered is left out instead of refused.
 */
#[Layout('customer::layouts.app')]
#[Title('Petrol Pumps & Fuel Stations')]
final class PumpList extends Component
{
    use WithPagination;

    /** As on Nearby Places. */
    public const PER_PAGE = 8;

    private const MAX_SEARCH = 80;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $fuel = '';

    #[Url(except: '')]
    public string $area = '';

    /** @var array<int, string> */
    #[Url(except: [])]
    public array $fuels = [];

    /** @var array<int, string> */
    #[Url(except: [])]
    public array $facilities = [];

    /** @var array<int, string> */
    #[Url(except: [])]
    public array $areas = [];

    #[Url(as: 'open24', except: false)]
    public bool $allDay = false;

    #[Url(except: false)]
    public bool $verified = false;

    #[Url(except: 'recommended')]
    public string $sort = 'recommended';

    /** Any filter change restarts at page one. */
    public function updated(): void
    {
        $this->resetPage();
    }

    /** The "Find Stations" button: its fields arrive with the call. */
    public function find(): void
    {
        $this->resetPage();
        $this->showResults();
    }

    public function pickFuel(string $fuel): void
    {
        $this->fuel = PumpFuelFamily::tryFrom($fuel)?->value ?? '';
        $this->find();
    }

    public function pickFacility(string $facility): void
    {
        $picked = PumpFacilityFilter::tryFrom($facility);
        $this->facilities = $picked === null ? [] : [$picked->value];
        $this->find();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'fuel', 'area', 'fuels', 'facilities', 'areas', 'allDay', 'verified']);
        $this->resetPage();
    }

    public function render(): View
    {
        $location = app(CustomerLocation::class);
        $filters = $this->filters();
        $listed = app(PumpListing::class)->look($filters, $this->sort, $location->pincode(), $location->gps(), self::PER_PAGE, $this->getPage());

        return view('customer::pump.list', [
            'found' => $listed->found,
            'areaOptions' => $listed->areas,
            'empty' => $filters->isEmpty() ? NearbyNote::whenEmpty($listed->found, $location->pincode(), PumpListing::reachKm(), $location->gps() !== null, 'fuel stations') : null,
        ]);
    }

    private function filters(): PumpListFilters
    {
        $fuels = array_map(PumpFuelFamily::tryFrom(...), self::texts([$this->fuel, ...$this->fuels]));
        $facilities = array_map(PumpFacilityFilter::tryFrom(...), self::texts($this->facilities));

        return new PumpListFilters(
            search: mb_substr($this->search, 0, self::MAX_SEARCH),
            fuels: array_values(array_unique(array_filter($fuels), SORT_REGULAR)),
            facilities: array_values(array_unique(array_filter($facilities), SORT_REGULAR)),
            area: trim($this->area),
            areas: self::texts($this->areas),
            allDay: $this->allDay,
            verified: $this->verified,
        );
    }

    /** @return list<string> without what someone else put in the address bar */
    private static function texts(array $values): array
    {
        return array_values(array_filter($values, fn (mixed $value): bool => is_string($value) && $value !== ''));
    }

    private function showResults(): void
    {
        $this->js("document.getElementById('pumpList')?.scrollIntoView({behavior:'smooth',block:'start'})");
    }
}
