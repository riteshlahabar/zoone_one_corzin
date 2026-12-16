{{--
    `/places` — nearby places.

    Content is the <main> of the design's nearby places listing only; the
    shell owns the chrome. The place-type tabs list real public places from
    Google (place.nearby-public); the "ZooneOne stores" tab is the
    approved-store listing (place.nearby-stores). Page CSS is in
    place.nearby-styles and place.nearby-public-styles, scoped to #nearbyPlaces.

    Expects: $type (property), $tabs, $radii, $locationLabel, plus the
    partial's own data.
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
            <p>Discover everyday essentials, important destinations and local favourites
                around your location.</p>

            <div class="herofield" data-field="search">
                <label class="sr-only" for="placeSearch">Search nearby places</label>
                <div class="herosearch">
                    @if ($type === 'stores')
                        <input id="placeSearch" type="search" maxlength="80" wire:key="search-stores"
                            wire:model.live.debounce.500ms="search"
                            placeholder="Search hospitals, restaurants, petrol pumps...">
                    @else
                        {{-- Filters the list in the browser: typing must not cost a lookup. --}}
                        <input id="placeSearch" type="search" maxlength="80" wire:key="search-public"
                            wire:model="search"
                            placeholder="Search hospitals, restaurants, petrol pumps...">
                    @endif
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
            @if ($type === 'stores' && ! $measured && ! $places->isEmpty())
                <small>We can't measure distance from this pincode yet, so places are listed by name.</small>
            @endif
        @else
            <span>&#8982; <b>Choose your location</b> to see places around you and how far each one is.</span>
        @endif
        <span class="loc-actions">
            <button type="button" class="loc-btn" onclick="window.zoUseMyLocation(this)">Use my current location</button>
            <button type="button" class="loc-btn ghost"
                onclick="window.scrollTo({top: 0, behavior: 'smooth'}); document.querySelector('.locbtn')?.click()">
                {{ $locationLabel !== null ? 'Change location' : 'Choose pincode' }} &#8599;
            </button>
        </span>
    </div>

    <section class="types-section">
        <div class="kicker">BROWSE BY PLACE TYPE</div>
        <h2>What are you looking for?</h2>
        <nav class="types" aria-label="Place types">
            <button type="button" @class(['type-tab', 'active' => $type === 'all']) wire:click="selectType('all')">
                <span class="type-icon" aria-hidden="true">&#8982;</span><b>All Places</b>
            </button>
            @foreach ($tabs as $tab)
                <button type="button" @class(['type-tab', 'active' => $type === $tab->value])
                    wire:click="selectType('{{ $tab->value }}')" wire:key="tab-{{ $tab->value }}">
                    <span class="type-icon" aria-hidden="true">{!! $tab->icon() !!}</span><b>{{ $tab->tabLabel() }}</b>
                </button>
            @endforeach
            <button type="button" @class(['type-tab', 'active' => $type === 'stores']) wire:click="selectType('stores')">
                <span class="type-icon" aria-hidden="true">&#9638;</span><b>{{ \App\Support\BusinessName::current() }} stores</b>
            </button>
        </nav>
    </section>

    @if ($type === 'stores')
        @include('customer::place.nearby-stores')
    @else
        @include('customer::place.nearby-public')
    @endif
</main>

@include('customer::place.nearby-styles')
@include('customer::place.nearby-public-styles')
