{{--
    The place-type tabs of /places: public places from OpenStreetMap around
    the customer's pincode centroid. Nearest first, always. No ratings — OSM
    has none. Every OSM string is echoed with {{ }} only.

    Expects: $placeType (?PlaceType), $osmPlaces (?paginator), $osmError,
    $point (?array), $radii, $locationLabel
--}}
@php
    $what = $placeType?->tabLabel() ?? 'Places';
    $mapQuery = $point === null ? null
        : ($placeType?->label() ?? 'places').' near '.sprintf('%.4F,%.4F', $point['lat'], $point['lng']);
@endphp
<section class="osm-results" id="place-results" x-data="{ view: 'list' }">
    <div class="main-layout osm-layout">
        <aside class="map-panel" x-ref="map">
            @if ($mapQuery !== null)
                <div class="map-label">&#8982; Map preview <span>&bull; {{ $what }} near you</span></div>
                <iframe title="Map of {{ strtolower($what) }} near you" loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    src="https://www.google.com/maps?q={{ urlencode($mapQuery) }}&amp;z=14&amp;output=embed"></iframe>
            @else
                <div class="map-empty">
                    <b>Your map appears here</b>
                    Use your current location or choose a pincode above.
                </div>
            @endif
        </aside>

        <div class="results" x-ref="list">
            <div class="results-head">
                <div>
                    <strong>{{ $placeType === null ? 'Popular places nearby' : $what.' nearby' }}</strong>
                    @if ($point !== null)
                        <small>Around {{ $point['label'] }} &middot; nearest first</small>
                    @endif
                </div>
                <div class="view-toggle" role="group" aria-label="View">
                    <button type="button" :class="{ active: view === 'list' }"
                        x-on:click="view = 'list'; $refs.list.scrollIntoView({behavior: 'smooth', block: 'start'})">&#9783; List</button>
                    <button type="button" :class="{ active: view === 'map' }"
                        x-on:click="view = 'map'; $refs.map.scrollIntoView({behavior: 'smooth', block: 'center'})">&#8982; Map</button>
                </div>
            </div>

            <div class="toolbar">
                <div class="field" data-field="withinKm">
                    <label class="sr-only" for="osmRadius">Distance</label>
                    <select id="osmRadius" wire:model.live="withinKm" @disabled($point === null)>
                        @foreach ($radii as $km)
                            <option value="{{ $km }}">Within {{ $km }} km</option>
                        @endforeach
                    </select>
                    @error('withinKm')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>
                <label class="check" data-field="openNow" title="Only places whose opening hours we can read">
                    <input type="checkbox" wire:model.live="openNow"> Open now
                </label>
                <button type="button" class="clear" wire:click="clearFilters">Clear filters</button>
            </div>

            <div wire:loading.delay class="count">Looking around you&hellip;</div>

            @if ($point === null)
                <div class="empty">
                    <b>Where should we look?</b>
                    Use your current location or choose a pincode to see {{ strtolower($what) }} around you.
                    <div class="empty-actions">
                        <button type="button" class="loc-btn" onclick="window.zoUseMyLocation(this)">Use my current location</button>
                        <button type="button" class="loc-btn ghost"
                            onclick="window.scrollTo({top: 0, behavior: 'smooth'}); document.querySelector('.locbtn')?.click()">Choose pincode</button>
                    </div>
                </div>
            @elseif ($osmError !== null)
                <div class="empty error" role="alert">
                    <b>{{ $osmError }}</b>
                    <button type="button" class="loc-btn" wire:click="$refresh">Try again</button>
                </div>
            @elseif ($osmPlaces->isEmpty())
                <div class="empty">
                    <b>No {{ strtolower($what) }} found within {{ $withinKm }} km</b>
                    Try a wider distance{{ $openNow ? ', or turn off “Open now”' : '' }}{{ $search !== '' ? ', or clear the search' : '' }}.
                </div>
            @else
                <p class="count">{{ $osmPlaces->total() }} {{ \Illuminate\Support\Str::plural('place', $osmPlaces->total()) }}
                    found{{ $search === '' ? '' : ' for “'.$search.'”' }}.</p>
                <div class="place-list">
                    @foreach ($osmPlaces as $osm)
                        @include('customer::place.osm-place-card', ['osm' => $osm])
                    @endforeach
                </div>
                @include('customer::place.pager', ['paginator' => $osmPlaces, 'noun' => 'place'])
            @endif
        </div>
    </div>

    <p class="osm-credit">Place data &copy; <a href="https://www.openstreetmap.org/copyright" target="_blank"
            rel="nofollow noopener noreferrer">OpenStreetMap contributors</a>. Opening hours are shown only where they are simple to read; check before you travel.</p>
</section>
