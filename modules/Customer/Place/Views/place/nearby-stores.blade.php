{{--
    The "ZooneOne stores" tab of /places: approved stores, through
    NearbyPlaceRepository. The map shows this page's stores; each card's
    Directions opens Google Maps.

    Expects: $found (NearbyPage of NearbyPlace), $filtered, $pins, $centre, $measured,
    $fromGps, $verticals, $radii, $km, $sortOptions, $locationLabel
--}}
<div class="categories">
    <button type="button" class="cat {{ $businessType === '' ? 'active' : '' }}"
        wire:click="selectVertical('')">
        <span aria-hidden="true">&#10022;</span>All stores
    </button>
    @foreach ($verticals as $vertical)
        <button type="button"
            class="cat {{ $businessType === $vertical->id ? 'active' : '' }}"
            wire:click="selectVertical('{{ $vertical->id }}')" wire:key="vertical-{{ $vertical->id }}">
            <span aria-hidden="true">&#9638;</span>{{ $vertical->name }}
        </button>
    @endforeach
</div>

<div class="main-layout" x-data>
    @include('customer::place.nearby-map', ['what' => 'Stores'])

    <div class="results">
        <div class="toolbar">
            @include('customer::place.radius-field')
            <label class="check" data-field="openNow">
                <input type="checkbox" wire:model.live="openNow"> Open now
            </label>
            {{-- A list by name has no distance to sort. --}}
            @if (in_array($found->reach, [\App\Places\NearbyReach::Near, \App\Places\NearbyReach::Further], true))
                <div class="field" data-field="sort">
                    <label class="sr-only" for="placeSort">Sort places</label>
                    <select id="placeSort" wire:model.live="sort">
                        @foreach ($sortOptions as $key => $label)
                            <option value="{{ $key }}">Sort: {{ $label }}</option>
                        @endforeach
                    </select>
                    @error('sort')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>
            @endif
            <button type="button" class="clear" wire:click="clearFilters">Clear filters</button>
        </div>

        @include('customer::place.results-summary', ['noun' => 'store', 'nothing' => 'stores'])

        <div class="places">
            @foreach ($found->rows as $place)
                @include('customer::place.place-card', ['place' => $place])
            @endforeach
        </div>

        @include('customer::place.pager', ['paginator' => $found->rows, 'noun' => 'store'])
    </div>
</div>

<div class="trust">
    <div>
        <h3>Every store here is a verified local business</h3>
        <p>Only stores {{ \App\Support\BusinessName::current() }} has approved are listed, so the details you see are real.</p>
    </div>
    @if (Route::has('customer.stores'))
        <a href="{{ route('customer.stores') }}" wire:navigate>Browse all stores &#8599;</a>
    @endif
</div>
