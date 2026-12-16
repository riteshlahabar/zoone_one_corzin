{{--
    The place-type tabs of /places: public places from Google around the
    customer's pincode centroid, in Google's nearest-first order. Every string
    from outside is echoed with {{ }} only. The search box filters the list
    here in the browser, so typing never costs a lookup.

    Expects: $placeType (?PlaceType), $publicPlaces (?Collection),
    $unavailable (?PlacesUnavailable), $point (?array), $radii, $tabs
--}}
@php
    $what = $placeType?->tabLabel() ?? 'Places';
    $near = $point === null ? null : sprintf(' near %.4F,%.4F', $point['lat'], $point['lng']);
@endphp
<section class="public-results" id="place-results" x-data="{ view: 'list' }">
    <div class="main-layout">
        <aside class="map-panel" x-ref="map">
            @if ($point !== null)
                <div class="map-label">&#8982; Map preview <span>&bull; {{ $what }} near you</span></div>
                <iframe title="Map of {{ \App\Support\FieldLabel::midSentence($what) }} near you" loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    src="{{ \App\Places\GoogleMapsLinks::searchEmbed($placeType?->label() ?? 'places', $point['lat'], $point['lng']) }}"></iframe>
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
                        <small>Around {{ $point['label'] }}{{ $unavailable === null ? ' · nearest first' : '' }}</small>
                    @endif
                </div>
                <div class="view-toggle" role="group" aria-label="View">
                    <button type="button" :class="{ active: view === 'list' }"
                        x-on:click="view = 'list'; $refs.list.scrollIntoView({behavior: 'smooth', block: 'start'})">&#9783; List</button>
                    <button type="button" :class="{ active: view === 'map' }"
                        x-on:click="view = 'map'; $refs.map.scrollIntoView({behavior: 'smooth', block: 'center'})">&#8982; Map</button>
                </div>
            </div>

            @if ($unavailable === null)
                <div class="toolbar">
                    <div class="field" data-field="withinKm">
                        <label class="sr-only" for="publicRadius">Distance</label>
                        <select id="publicRadius" wire:model.live="withinKm" @disabled($point === null)>
                            @foreach ($radii as $km)
                                <option value="{{ $km }}">Within {{ $km }} km</option>
                            @endforeach
                        </select>
                        @error('withinKm')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>
                    <label class="check" data-field="openNow" title="Only places listed as open right now">
                        <input type="checkbox" wire:model.live="openNow" @disabled($point === null)> Open now
                    </label>
                    <button type="button" class="clear" wire:click="clearFilters">Clear filters</button>
                </div>
            @endif

            <div wire:loading.delay class="count">Looking around you&hellip;</div>

            @if ($point === null)
                <div class="empty">
                    <b>{{ $locationLabel === null ? 'Where should we look?' : 'Pincode '.$locationLabel.' has no map location yet' }}</b>
                    Use your current location or choose {{ $locationLabel === null ? 'a' : 'another nearby' }} pincode to see {{ \App\Support\FieldLabel::midSentence($what) }} around you.
                    <div class="empty-actions">
                        <button type="button" class="loc-btn" onclick="window.zoUseMyLocation(this)">Use my current location</button>
                        <button type="button" class="loc-btn ghost"
                            onclick="window.scrollTo({top: 0, behavior: 'smooth'}); document.querySelector('.locbtn')?.click()">Choose pincode</button>
                    </div>
                </div>
            @elseif ($unavailable !== null)
                @include('customer::place.nearby-links')
            @elseif ($publicPlaces->isEmpty())
                <div class="empty">
                    @if ($openNow)
                        <b>None of the nearest {{ \App\Support\FieldLabel::midSentence($what) }} is listed as open now</b>
                        Try a wider distance, or turn off &ldquo;Open now&rdquo;.
                    @else
                        <b>No {{ \App\Support\FieldLabel::midSentence($what) }} found within {{ $withinKm }} km</b>
                        Try a wider distance.
                    @endif
                </div>
            @else
                <div class="google-results" wire:key="results-{{ md5($publicPlaces->pluck('id')->join('|')) }}"
                    x-data="{
                        names: @js($publicPlaces->pluck('name')->all()),
                        get needle() { return (this.$wire.search || '').trim().toLowerCase() },
                        matches(name) { return name.toLowerCase().includes(this.needle) },
                        get shown() { return this.names.filter(name => this.matches(name)).length },
                    }">
                    <p class="count">Showing <span x-text="shown">{{ $publicPlaces->count() }}</span> of the nearest
                        {{ $publicPlaces->count() }} {{ \Illuminate\Support\Str::plural('place', $publicPlaces->count()) }}.</p>
                    <div class="place-list">
                        @foreach ($publicPlaces as $place)
                            @include('customer::place.public-place-card', ['place' => $place])
                        @endforeach
                    </div>
                    @include('customer::place.google-credit', [
                        'credits' => $publicPlaces->flatMap->attributions->unique('name')->values()->all(),
                    ])
                </div>
            @endif

            @if ($point !== null)
                <a class="map-search" target="_blank" rel="nofollow noopener noreferrer"
                    href="{{ \App\Places\GoogleMapsLinks::search($what, $point['lat'], $point['lng']) }}"
                    data-what="{{ $what }}" data-near="{{ $near }}"
                    :href="'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(($wire.search || $el.dataset.what) + $el.dataset.near)">
                    Search <span x-text="$wire.search ? '“' + $wire.search + '”' : {{ \Illuminate\Support\Js::from(\App\Support\FieldLabel::midSentence($what)) }}">{{ \App\Support\FieldLabel::midSentence($what) }}</span>
                    near you in <span translate="no">Google Maps</span> &#8599;</a>
            @endif
        </div>
    </div>
</section>
