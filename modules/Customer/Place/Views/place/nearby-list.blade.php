{{--
    The All and category tabs of /places: places the admin added and approved
    stores, only those near the customer or, without a location, all by name.

    Expects: $category (?Category), $found (NearbyPage of NearbyEntry), $unmet,
    $pins, $centre, $measured, $fromGps, $radii, $km, $locationLabel
--}}
@php
    $what = $category?->name ?? 'Places';
    $near = $found->reach !== \App\Places\NearbyReach::Everywhere;
@endphp
<section class="public-results" id="place-results" x-data="{ view: 'list' }">
    <div class="main-layout">
        @include('customer::place.nearby-map')

        <div class="results" x-ref="list">
            <div class="results-head">
                <div>
                    <strong>{{ $category === null ? ($near ? 'Places around you' : 'All places') : $what.($near ? ' nearby' : '') }}</strong>
                    <small>{{ match ($found->reach) {
                        \App\Places\NearbyReach::Near => 'Nearest first',
                        \App\Places\NearbyReach::Unmeasured => 'In pincode '.$locationLabel,
                        \App\Places\NearbyReach::Everywhere => 'By name',
                    } }}</small>
                </div>
                <div class="view-toggle" role="group" aria-label="View">
                    <button type="button" :class="{ active: view === 'list' }"
                        x-on:click="view = 'list'; $refs.list.scrollIntoView({behavior: 'smooth', block: 'start'})">&#9783; List</button>
                    <button type="button" :class="{ active: view === 'map' }"
                        x-on:click="view = 'map'; $refs.map.scrollIntoView({behavior: 'smooth', block: 'center'})">&#8982; Map</button>
                </div>
            </div>

            <div class="toolbar">
                @include('customer::place.radius-field')
                <label class="check" data-field="openNow" title="Only places whose hours say they are open right now">
                    <input type="checkbox" wire:model.live="openNow"> Open now
                </label>
                <button type="button" class="clear" wire:click="clearFilters">Clear filters</button>
            </div>

            @include('customer::place.results-summary', ['noun' => 'place', 'listed' => $category === null ? null : \App\Support\FieldLabel::midSentence($what)])

            <div class="place-list">
                @foreach ($found->rows as $entry)
                    @include('customer::place.entry-card', ['entry' => $entry])
                @endforeach
            </div>

            @include('customer::place.pager', ['paginator' => $found->rows, 'noun' => 'place'])
        </div>
    </div>
</section>
