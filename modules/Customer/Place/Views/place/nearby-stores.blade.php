{{--
    The "ZooneOne stores" tab of /places: approved stores, through
    NearbyPlaceRepository. The map is Google's keyless embed of the chosen
    pincode; each card's Directions opens Google Maps.

    Expects: $places, $measured, $verticals, $radii, $sortOptions, $locationLabel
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

<div class="main-layout">
    <aside class="map-panel">
        @if ($locationLabel !== null)
            <iframe title="Map around pincode {{ $locationLabel }}" loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                src="https://www.google.com/maps?q={{ urlencode($locationLabel.', India') }}&amp;z=13&amp;output=embed"></iframe>
        @else
            <div class="map-empty">
                <b>Your map appears here</b>
                Set a pincode in the location box at the top.
            </div>
        @endif
    </aside>

    <div class="results">
        <div class="toolbar">
            <div class="field" data-field="withinKm">
                <label class="sr-only" for="placeRadius">Distance</label>
                <select id="placeRadius" wire:model.live="withinKm" @disabled($locationLabel === null)>
                    @foreach ($radii as $km)
                        <option value="{{ $km }}">Within {{ $km }} km</option>
                    @endforeach
                </select>
                @error('withinKm')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>
            <label class="check" data-field="openNow">
                <input type="checkbox" wire:model.live="openNow"> Open now
            </label>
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
            <button type="button" class="clear" wire:click="clearFilters">Clear filters</button>
        </div>

        <p class="count">{{ $places->total() }} {{ \Illuminate\Support\Str::plural('store', $places->total()) }}
            found{{ $search === '' ? '' : ' for “'.$search.'”' }}.</p>

        @if ($places->isEmpty())
            <div class="empty">
                @if ($locationLabel !== null)
                    <b>No stores listed near pincode {{ $locationLabel }}</b>
                    Try a wider distance, another category, or &ldquo;Show everywhere&rdquo; in the
                    location box.
                @else
                    <b>No stores match your filters</b>
                    Try a different search, or clear some filters.
                @endif
            </div>
        @else
            <div class="places">
                @foreach ($places as $place)
                    @include('customer::place.place-card', ['place' => $place])
                @endforeach
            </div>
        @endif

        @include('customer::place.pager', ['paginator' => $places, 'noun' => 'store'])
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
