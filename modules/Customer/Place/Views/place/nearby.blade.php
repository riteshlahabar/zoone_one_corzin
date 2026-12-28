{{--
    `/places` — nearby places.

    Content is the <main> of the design's nearby places listing only; the
    shell owns the chrome. All and the category tabs list the admin's places and
    approved stores (place.nearby-list); the "ZooneOne stores" tab is the
    approved-store listing (place.nearby-stores). Google only draws the map. Page CSS is in
    place.nearby-styles and place.nearby-list-styles, scoped to #nearbyPlaces.

    Expects: $type (property), $tabs (categories), $radii, $km, $measured, $fromGps,
    $roughBy (?string), $centre, $found (NearbyPage), $locationLabel, plus the partial's own data.
--}}
<main id="nearbyPlaces" class="wrap">
    <div class="breadcrumb">
        <a href="{{ route('customer.home') }}" wire:navigate>Home</a> &nbsp;&rsaquo;&nbsp;
        <b>Nearby Places</b>
    </div>

    <section @class(['hero', 'has-page-banner' => $pageBanner])>
        @includeWhen($pageBanner, 'customer::shell.page-banner', ['heading' => 'Find useful places nearby.'])
        <div class="hero-copy">
            @unless ($pageBanner)
                <div class="eyebrow">DISCOVER WHAT'S AROUND YOU</div>
                <h1>Find useful places<br>nearby.</h1>
                <p>Discover everyday essentials, important destinations and local favourites
                    around your location.</p>
            @endunless

            <div class="herofield" data-field="search">
                <label class="sr-only" for="placeSearch">Search nearby places</label>
                <div class="herosearch">
                    <input id="placeSearch" type="search" maxlength="80" wire:model.live.debounce.500ms="search"
                        placeholder="Search places, categories or areas...">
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
            <span>&#8982; Exploring around <b>pincode {{ $locationLabel }}</b>@if ($measured). Distances are from {{ $fromGps ? 'your current location' : 'the centre of pincode '.$locationLabel }}.@endif</span>
            @if ($roughBy !== null)
                <small>Your location is accurate only to about {{ $roughBy }}.</small>
            @elseif (! $measured && $found->reach === \App\Places\NearbyReach::Near)
                <small>We can't measure distance from this pincode yet, so only places in it are listed.</small>
            @endif
        @else
            <span>&#8982; <b>Choose your location</b> to see the nearest places first and how far each one is.</span>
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
        <div class="kicker">BROWSE BY CATEGORY</div>
        <h2>What are you looking for?</h2>
        {{-- One row that scrolls sideways, however many categories there are; it opens at the chosen tab. --}}
        <nav class="types" aria-label="Place categories" x-data
            x-init="const tab = $el.querySelector('.active'); if (tab) $el.scrollLeft = tab.offsetLeft - ($el.clientWidth - tab.offsetWidth) / 2">
            <button type="button" @class(['type-tab', 'active' => $type === 'all']) wire:click="selectType('all')">
                <span class="type-icon" aria-hidden="true">&#8982;</span><b>All Places</b>
            </button>
            <button type="button" @class(['type-tab', 'active' => $type === 'stores']) wire:click="selectType('stores')">
                <span class="type-icon" aria-hidden="true">&#9638;</span><b>{{ \App\Support\BusinessName::current() }} stores</b>
            </button>
            @foreach ($tabs as $tab)
                <button type="button" @class(['type-tab', 'active' => $type === $tab->slug]) title="{{ $tab->name }}"
                    wire:click="selectType('{{ $tab->slug }}')" wire:key="tab-{{ $tab->id }}">
                    <span class="type-icon" aria-hidden="true">
                        @if ($image = \App\Support\CategoryImageUrl::small($tab->image_path))
                            <img src="{{ $image }}" alt="" loading="lazy">
                        @else
                            &#10022;
                        @endif
                    </span><b>{{ $tab->name }}</b>
                </button>
            @endforeach
        </nav>
    </section>

    @if ($type === 'stores')
        @include('customer::place.nearby-stores')
    @else
        @include('customer::place.nearby-list')
    @endif
</main>

@include('customer::place.nearby-styles')
@include('customer::place.nearby-list-styles')
<x-map.scripts />
