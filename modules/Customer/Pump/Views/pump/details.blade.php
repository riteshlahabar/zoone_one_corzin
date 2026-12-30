{{--
    `/petrol-pumps/{id}` (an approved store) and `/petrol-pumps/listed/{id}` (a
    place the admin added): the <main> of the design's petrol pump details page,
    without what the pump has no data for. Page CSS: pump.details-styles, scoped
    to #petrolPump.

    Expects: $pump (App\Pump\PumpStation), $photos (list of large and small),
    $pins, $related, $tab; for a store also what customer::enquiry.window and
    customer::enquiry.mine need
--}}
@php
    use App\Enums\PumpFacilityType;
    use App\Enums\PumpFuelFamily;

    $offer = $pump->offer;
    $families = array_map(fn (PumpFuelFamily $family): string => $family->label(), $offer->families());
    $allDay = $pump->isAllDay();
@endphp
<main id="petrolPump" class="wrap">
    <div class="breadcrumb">
        <a href="{{ route('customer.home') }}" wire:navigate>Home</a> &nbsp;&rsaquo;&nbsp;
        <a href="{{ route('customer.places') }}" wire:navigate>Nearby Places</a> &nbsp;&rsaquo;&nbsp;
        <a href="{{ route('customer.pumps') }}" wire:navigate>Fuel Stations</a> &nbsp;&rsaquo;&nbsp;
        <b>{{ $pump->name }}</b>
    </div>

    <section class="hero">
        <div class="hero-copy">
            <div class="eyebrow">FUEL UP &bull; GET BACK ON THE ROAD</div>
            <h1>Your nearby fuel stop,<br>made easier.</h1>
            <p>Check fuel prices, CNG availability and useful facilities before you make a stop.</p>
        </div>
        @unless (str_ends_with($photos[0]['large'], \App\Support\PlacePhotoUrl::PLACEHOLDER))
            <div class="hero-art"><img src="{{ $photos[0]['large'] }}" alt=""></div>
        @endunless
    </section>

    <section class="section">
        @if ($offer->offers(PumpFuelFamily::Cng))
            <div class="cng-banner">
                <div class="cng-icon" aria-hidden="true">⛽</div>
                <div><b>CNG Available at this station</b><small>Dedicated CNG dispensing facility &middot; Availability status shown by the station</small></div>
                <span class="available">&#9679; AVAILABLE</span>
            </div>
        @endif

        <div class="main-grid">
            <div>
                <div @class(['gallery', 'single' => count($photos) === 1]) x-data="{ photo: @js($photos[0]['large']) }">
                    <div class="main-photo"><img src="{{ $photos[0]['large'] }}" :src="photo" alt="{{ $pump->name }}"></div>
                    @if (count($photos) > 1)
                        <div class="thumbs">
                            @foreach ($photos as $index => $picture)
                                <button type="button" :class="{ active: photo === $el.dataset.photo }" data-photo="{{ $picture['large'] }}"
                                    x-on:click="photo = $el.dataset.photo" aria-label="Show photo {{ $index + 1 }}">
                                    <img src="{{ $picture['small'] }}" alt="" loading="lazy"></button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="place-title-row">
                    <div>
                        <div class="place-type">{{ $pump->categoryLabel() }}</div>
                        <h2>{{ $pump->name }}</h2>
                    </div>
                    <span class="verified">&check; {{ $pump->isStore ? 'VERIFIED' : 'LISTED PLACE' }}</span>
                </div>

                <div class="meta">
                    @unless ($pump->rating->isUnrated())<span class="rating">&#9733; {{ $pump->rating->label() }}</span>@endunless
                    @if ($pump->distanceLabel() !== null)<span>&#8982; {{ $pump->distanceLabel() }} away</span>@endif
                    @if ($pump->openNote() !== null)<span>&#9719; {{ $pump->openNote() }}</span>@endif
                    @if ($families !== [])<span>⛽ {{ implode(' · ', $families) }}</span>@endif
                </div>

                @if ($pump->description() !== '')
                    {{-- Unescaped only because html() has just cleaned it. --}}
                    <div class="description abouttext">{!! \App\Support\StoreDescription::html($pump->description()) !!}</div>
                @endif

                <div class="chips">
                    @foreach (array_filter([...$families, $allDay ? '24×7 Service' : null,
                        $offer->hasFacility(PumpFacilityType::DigitalPayments) ? PumpFacilityType::DigitalPayments->label() : null]) as $chip)
                        <span class="chip">{{ $chip }}</span>
                    @endforeach
                </div>
            </div>

            @include('customer::pump.actions')
        </div>
    </section>

    @includeWhen($offer->fuels->isNotEmpty(), 'customer::pump.rates')
    @includeWhen($offer->chargers->isNotEmpty(), 'customer::pump.chargers')

    <section class="section tabbed">
        <div class="content-grid">
            @include('customer::pump.tabs')

            <aside>
                <div class="side-card">
                    <h3>Location &amp; directions</h3>
                    <div class="map-box">
                        @if ($pins !== [])
                            <x-map.google style="height:220px" :pins="$pins" :label="'Map of '.$pump->name" />
                        @endif
                        <div class="map-caption">{{ $pump->address() }}</div>
                    </div>
                </div>
                @if ($offer->fuels->isNotEmpty())
                    <div class="side-card">
                        <h3>Rate information</h3>
                        <p class="muted">Each rate shows when it was last updated. Confirm the current rate with the station before you fill.</p>
                    </div>
                @endif
            </aside>
        </div>
    </section>

    @if ($related->isNotEmpty())
        <section class="section related-section">
            <div class="section-head">
                <div>
                    <div class="eyebrow dark">EXPLORE MORE</div>
                    <h2>Other useful places nearby</h2>
                    <p>Discover more local destinations around your selected area.</p>
                </div>
                <a class="more" href="{{ route('customer.places') }}" wire:navigate>View nearby places &#8599;</a>
            </div>
            <div class="related">
                @foreach ($related as $other)
                    <a class="related-card" href="{{ $other->url() }}" wire:navigate wire:key="related-{{ $other->key() }}">
                        <img src="{{ $other->smallImageUrl() }}" alt="" loading="lazy">
                        <div><b>{{ $other->name }}</b>
                            <small>{{ implode(' · ', array_filter([$other->categoryLabel(), $other->rating->isUnrated() ? null : '★ '.$other->rating->stars(), $other->distanceLabel()])) }}</small></div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @includeWhen($pump->isStore, 'customer::enquiry.window')
</main>

<x-map.scripts />
@include('customer::pump.details-styles')
@include('customer::engagement.open-reviews-styles')
