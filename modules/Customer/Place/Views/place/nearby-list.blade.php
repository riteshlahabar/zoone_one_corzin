{{--
    The All and place-type tabs of /places: places the admin added near the
    chosen pincode, and under All the approved stores too.

    Expects: $placeType (?PlaceType), $entries (paginator of NearbyEntry),
    $pins, $centre, $measured, $radii, $locationLabel
--}}
@php
    $what = $placeType?->tabLabel() ?? 'Places';
    $filtered = $openNow || trim($search) !== '';
@endphp
<section class="public-results" id="place-results" x-data="{ view: 'list' }">
    <div class="main-layout">
        @include('customer::place.nearby-map')

        <div class="results" x-ref="list">
            <div class="results-head">
                <div>
                    <strong>{{ $placeType === null ? 'Places around you' : $what.' nearby' }}</strong>
                    @if ($locationLabel !== null)
                        <small>Pincode {{ $locationLabel }} first{{ $measured ? ', then the nearest' : '' }}</small>
                    @endif
                </div>
                <div class="view-toggle" role="group" aria-label="View">
                    <button type="button" :class="{ active: view === 'list' }"
                        x-on:click="view = 'list'; $refs.list.scrollIntoView({behavior: 'smooth', block: 'start'})">&#9783; List</button>
                    <button type="button" :class="{ active: view === 'map' }"
                        x-on:click="view = 'map'; $refs.map.scrollIntoView({behavior: 'smooth', block: 'center'})">&#8982; Map</button>
                </div>
            </div>

            @if ($locationLabel === null)
                <div class="empty">
                    <b>Where should we look?</b>
                    Use your current location or choose a pincode to see {{ \App\Support\FieldLabel::midSentence($what) }} around you.
                    <div class="empty-actions">
                        <button type="button" class="loc-btn" onclick="window.zoUseMyLocation(this)">Use my current location</button>
                        <button type="button" class="loc-btn ghost"
                            onclick="window.scrollTo({top: 0, behavior: 'smooth'}); document.querySelector('.locbtn')?.click()">Choose pincode</button>
                    </div>
                </div>
            @else
                <div class="toolbar">
                    @if ($measured)
                        <div class="field" data-field="withinKm">
                            <label class="sr-only" for="listRadius">Distance</label>
                            <select id="listRadius" wire:model.live="withinKm">
                                @foreach ($radii as $km)
                                    <option value="{{ $km }}">Within {{ $km }} km</option>
                                @endforeach
                            </select>
                            @error('withinKm')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>
                    @endif
                    <label class="check" data-field="openNow" title="Only places whose hours say they are open right now">
                        <input type="checkbox" wire:model.live="openNow"> Open now
                    </label>
                    <button type="button" class="clear" wire:click="clearFilters">Clear filters</button>
                </div>

                @if ($entries->isEmpty())
                    <div class="empty">
                        @if ($filtered)
                            <b>No {{ \App\Support\FieldLabel::midSentence($what) }} match your filters</b>
                            Try a different search, or clear the filters.
                        @else
                            <b>No {{ \App\Support\FieldLabel::midSentence($what) }} added yet</b>
                            {{ $measured ? 'Nothing within '.$withinKm.' km of' : 'Nothing in' }} pincode {{ $locationLabel }} so far.
                        @endif
                    </div>
                @else
                    <p class="count">{{ $entries->total() }} {{ \Illuminate\Support\Str::plural('place', $entries->total()) }} found.</p>
                    <div class="place-list">
                        @foreach ($entries as $entry)
                            @include('customer::place.entry-card', ['entry' => $entry])
                        @endforeach
                    </div>
                @endif

                @include('customer::place.pager', ['paginator' => $entries, 'noun' => 'place'])
            @endif
        </div>
    </div>
</section>
