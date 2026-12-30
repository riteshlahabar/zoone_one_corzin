{{--
    `/petrol-pumps` — the <main> of the design's petrol pump list. The header,
    footer and location picker are the site's. Page CSS: pump.list-styles, scoped
    to #petrolPumps.

    Expects: the component's own properties, $found (NearbyPage of PumpStation),
    $areaOptions (list of areas), $empty (?NearbyNote, when nothing is in reach)
--}}
@php
    use App\Enums\PumpFuelFamily;
    use App\Pump\PumpFacilityFilter;

    $total = $found->rows->total();
@endphp
<main id="petrolPumps" class="wrap">
    <div class="breadcrumb">
        <a href="{{ route('customer.home') }}" wire:navigate>Home</a> &nbsp;&rsaquo;&nbsp;
        <a href="{{ route('customer.places') }}" wire:navigate>Nearby Places</a> &nbsp;&rsaquo;&nbsp;
        <b>Petrol Pumps &amp; Fuel Stations</b>
    </div>

    <section class="hero">
        <div class="hero-copy">
            <div class="eyebrow">FUEL STATIONS &bull; EV CHARGING &bull; VEHICLE SERVICES</div>
            <h1>Find fuel nearby.<br>Keep moving with confidence.</h1>
            <p>Discover petrol pumps, diesel and CNG stations, EV charging points and helpful vehicle facilities around your selected location.</p>
        </div>
    </section>

    <form class="search-panel" wire:submit="find" role="search">
        <div class="search-grid">
            <div class="field">
                <label for="pumpSearch">Search station or facility</label>
                <input id="pumpSearch" type="search" maxlength="80" wire:model="search" placeholder="e.g. CNG, EV charging, petrol pump...">
            </div>
            <div class="field">
                <label for="pumpFuel">Fuel / charging type</label>
                <select id="pumpFuel" wire:model="fuel">
                    <option value="">All fuel types</option>
                    @foreach (PumpFuelFamily::options() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="pumpArea">Area / location</label>
                <select id="pumpArea" wire:model="area">
                    <option value="">All nearby areas</option>
                    @foreach ($areaOptions as $name)
                        <option value="{{ $name }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="search-btn" wire:loading.attr="disabled">Find Stations&nbsp; &rarr;</button>
        </div>
    </form>

    <section class="section explore">
        <div class="section-head">
            <div>
                <div class="eyebrow dark">EXPLORE FUEL &amp; CHARGING</div>
                <h2>Find the facility you need</h2>
                <p>Choose a fuel type or service to narrow down nearby stations.</p>
            </div>
        </div>
        <div class="category-grid">
            @foreach ([
                ['pickFuel', PumpFuelFamily::Petrol, '⛽', 'Petrol Pumps', 'Regular & premium petrol'],
                ['pickFuel', PumpFuelFamily::Diesel, '🚚', 'Diesel Stations', 'Diesel & power diesel'],
                ['pickFuel', PumpFuelFamily::Cng, '🟢', 'CNG Stations', 'Auto & vehicle CNG'],
                ['pickFuel', PumpFuelFamily::Ev, '⚡', 'EV Charging', 'AC & DC charging'],
                ['pickFacility', PumpFacilityFilter::Air, '🛞', 'Air & Nitrogen', 'Tyre air facilities'],
                ['pickFacility', PumpFacilityFilter::Washroom, '🚻', 'Convenience', 'Washrooms & more'],
            ] as [$pick, $what, $icon, $title, $note])
                <button type="button" class="category" wire:click="{{ $pick }}('{{ $what->value }}')">
                    <span class="cat-icon" aria-hidden="true">{{ $icon }}</span><b>{{ $title }}</b><small>{{ $note }}</small>
                </button>
            @endforeach
        </div>
    </section>

    <section class="section results">
        <div class="results-head">
            <div>
                <h3>Fuel stations near you</h3>
                <span role="status">Showing {{ $total }} fuel {{ \Illuminate\Support\Str::plural('station', $total) }}</span>
            </div>
            <div class="field sort">
                <label for="pumpSort">Sort by</label>
                <select id="pumpSort" wire:model.live="sort">
                    @foreach (\App\Pump\PumpListing::SORTS as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="layout">
            @include('customer::pump.filters')

            <div>
                <div class="pump-list" id="pumpList">
                    @foreach ($found->rows as $pump)
                        @include('customer::pump.card', ['pump' => $pump])
                    @endforeach
                </div>
                @if ($empty !== null)
                    <div class="no-results"><b>{{ $empty->title }}</b>@if ($empty->hint !== '')<br>{{ $empty->hint }}@endif</div>
                @elseif ($total === 0)
                    <div class="no-results">No fuel stations match your filters. Try changing your search or clearing the filters.</div>
                @endif
                @include('customer::place.pager', ['paginator' => $found->rows, 'noun' => 'station'])
            </div>
        </div>
    </section>

    <section class="section plan">
        <div class="section-head">
            <div>
                <div class="eyebrow dark">PLAN YOUR STOP</div>
                <h2>More than just refuelling</h2>
                <p>Compare station facilities before you make the trip.</p>
            </div>
        </div>
        <div class="trust-strip">
            @foreach ([
                ['⛽', 'Fuel options at a glance', 'Check petrol, diesel, CNG and premium fuel availability.'],
                ['⚡', 'EV charging information', 'See charger types and power ratings where listed.'],
                ['🚻', 'Useful station amenities', 'Find air, washrooms, ATM, food and other facilities.'],
            ] as [$icon, $title, $note])
                <div class="trust"><span class="trust-icon" aria-hidden="true">{{ $icon }}</span><div><b>{{ $title }}</b><small>{{ $note }}</small></div></div>
            @endforeach
        </div>
    </section>
</main>

@include('customer::pump.list-styles')
