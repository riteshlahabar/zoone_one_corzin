{{--
    `/places` — nearby places.

    Content is the <main> of the design's nearby places listing only; the
    shell owns the chrome. A "place" is an approved store. Shared primitives
    come from chrome.css; page CSS is in place.nearby-styles, scoped to
    #nearbyPlaces. The map is Google's keyless embed of the chosen pincode
    (no package, no API key); each card's Directions opens Google Maps.
--}}
<main id="nearbyPlaces" class="wrap">
    <div class="breadcrumb">
        <a href="{{ route('customer.home') }}" wire:navigate>Home</a> &nbsp;&rsaquo;&nbsp;
        <b>Nearby Places</b>
    </div>

    <section class="hero">
        <div class="hero-copy">
            <div class="eyebrow">DISCOVER WHAT'S AROUND YOU</div>
            <h1>Find useful places<br>nearby.</h1>
            <p>Shops, services and local businesses close to you, with directions and
                opening hours in one place.</p>

            <div class="herofield" data-field="search">
                <label class="sr-only" for="placeSearch">Search nearby places</label>
                <div class="herosearch">
                    <input id="placeSearch" type="search" maxlength="80"
                        wire:model.live.debounce.500ms="search"
                        placeholder="Search places, city or pincode...">
                    <span class="herohint" wire:loading wire:target="search">Searching&hellip;</span>
                </div>
                @error('search')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>
        </div>
    </section>

    <div class="location-strip">
        @if ($locationLabel !== null)
            <span>&#8982; Exploring around <b>pincode {{ $locationLabel }}</b></span>
            @unless ($measured || $places->isEmpty())
                <small>We can't measure distance from this pincode yet, so places are listed by name.</small>
            @endunless
        @else
            <span>&#8982; <b>Choose your location</b> in the box at the top to see how far each place is.</span>
        @endif
    </div>

    {{--
        Public essentials ZOONE ONE holds no data for (fuel, hospitals, stays,
        EV charging). Each opens a Google Maps search around the chosen
        pincode in a new tab: no key, no package, nothing stored.
    --}}
    <div class="essentials">
        <b>Essentials near you</b>
        @foreach (['Petrol pumps' => '&#9981;', 'Hospitals' => '&#9961;', 'ATMs' => '&#8377;', 'Hotels' => '&#9971;', 'EV charging' => '&#9889;'] as $kind => $icon)
            <a target="_blank" rel="noopener noreferrer"
                href="https://www.google.com/maps/search/?api=1&amp;query={{ urlencode($kind.($locationLabel !== null ? ' near '.$locationLabel : ' near me')) }}">
                <span aria-hidden="true">{!! $icon !!}</span>{{ $kind }} &#8599;
            </a>
        @endforeach
    </div>

    <div class="categories">
        <button type="button" class="cat {{ $superCategoryId === 0 ? 'active' : '' }}"
            wire:click="selectVertical(0)">
            <span aria-hidden="true">&#10022;</span>All places
        </button>
        @foreach ($verticals as $vertical)
            <button type="button"
                class="cat {{ $superCategoryId === (int) $vertical->id ? 'active' : '' }}"
                wire:click="selectVertical({{ (int) $vertical->id }})">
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

            <p class="count">{{ $places->total() }} {{ \Illuminate\Support\Str::plural('place', $places->total()) }}
                found{{ $search === '' ? '' : ' for “'.$search.'”' }}.</p>

            @if ($places->isEmpty())
                <div class="empty">
                    @if ($locationLabel !== null)
                        <b>Nothing listed near pincode {{ $locationLabel }}</b>
                        Try a wider distance, another category, or &ldquo;Show everywhere&rdquo; in the
                        location box.
                    @else
                        <b>No places match your filters</b>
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

            @include('customer::place.pager', ['paginator' => $places, 'noun' => 'place'])
        </div>
    </div>

    <div class="trust">
        <div>
            <h3>Every place here is a verified local business</h3>
            <p>Only stores ZOONE ONE has approved are listed, so the details you see are real.</p>
        </div>
        @if (Route::has('customer.stores'))
            <a href="{{ route('customer.stores') }}" wire:navigate>Browse all stores &#8599;</a>
        @endif
    </div>
</main>

@include('customer::place.nearby-styles')
