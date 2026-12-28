{{--
    `/places/{id}` — one place.

    Content is the <main> of the design's place details page. The picture is
    the store's cover, else its shop photograph, else the neutral placeholder;
    the "also like" cards show the small copy of the same. The Reviews tab
    shows the aggregate rating only: reviews are written from delivered orders
    and there is no public review list yet. Page CSS lives in
    place.details-styles, scoped to #placeDetails.

    Expects: $place, $store, $related, $notSoldTo (the customer's pincode when
    the store does not sell to it, else null)
--}}
<main id="placeDetails" class="wrap">
    <div class="breadcrumb">
        <a href="{{ route('customer.home') }}" wire:navigate>Home</a> &nbsp;&rsaquo;&nbsp;
        <a href="{{ route('customer.places') }}" wire:navigate>Nearby Places</a> &nbsp;&rsaquo;&nbsp;
        <b>{{ $store->store_name }}</b>
    </div>

    <section class="gallery">
        @php($srcset = $store->coverSrcset())
        <img src="{{ $store->coverUrl() ?? asset('assets/customer/placeholder.svg') }}"
            @if ($srcset !== null) srcset="{{ $srcset }}" sizes="(max-width: 1280px) 100vw, 1224px" @endif
            alt="{{ $store->store_name }}" fetchpriority="high">
    </section>

    <div class="detail-layout">
        <div>
            <div class="title-row">
                <div>
                    <span class="listed">&check; LISTED BUSINESS</span>
                    <h1>{{ $store->store_name }}</h1>
                    <span class="type">{{ $store->category?->name }}</span>
                </div>
            </div>

            <div class="chips">
                <span class="chip rating">&#9733; {{ $place->rating->label() }}</span>
                @if ($place->distanceLabel() !== null)
                    <span class="chip">&#8982; {{ $place->distanceLabel() }} away</span>
                @endif
                @if ($store->isOpenNow())
                    <span class="chip open">&bull; Open until {{ $store->tradingHours()->closesAtLabel() }}</span>
                @else
                    <span class="chip">&bull; Closed now</span>
                @endif
                @if (\App\Support\DeliveryText::appliesTo($store))
                    <span class="chip">&#9635; {{ $store->delivery_type->customerLabel() }}</span>
                @endif
                @if ($notSoldTo !== null)
                    <span class="chip">Does not sell to pincode {{ $notSoldTo }}</span>
                @endif
            </div>

            <nav class="tabs" aria-label="Place sections">
                @foreach (\Modules\Customer\Place\Livewire\PlaceDetails::TABS as $key => $label)
                    <button type="button" class="{{ $tab === $key ? 'active' : '' }}"
                        wire:click="showTab('{{ $key }}')">{{ $label }}</button>
                @endforeach
            </nav>

            <div class="tab-body">
                @if ($tab === 'hours')
                    <ul class="info-list">
                        @foreach ($store->tradingHours()->week() as $row)
                            <li><span>{{ $row['day'] }}</span><b>{{ $row['label'] }}</b></li>
                        @endforeach
                        <li><span>Right now</span><b>{{ $store->isOpenNow() ? 'Open' : 'Closed' }}</b></li>
                    </ul>
                    <p class="note">Times are India Standard Time. The store can close early on the day.</p>
                @elseif ($tab === 'reviews')
                    @if ($place->rating->isUnrated())
                        <p class="note">No reviews yet. Reviews come from customers who ordered here.</p>
                    @else
                        <div class="score">
                            <b>{{ $place->rating->stars() }}</b>
                            <span>{{ str_repeat('★', $place->rating->filledStars()) }}{{ str_repeat('☆', 5 - $place->rating->filledStars()) }}</span>
                            <small>{{ $place->rating->label() }} from verified orders</small>
                        </div>
                    @endif
                @else
                    <p class="about">{{ $store->store_name }} is a {{ strtolower((string) $store->category?->name) ?: 'local' }}
                        business in {{ $store->city }}, listed and verified on {{ \App\Support\BusinessName::current() }}.</p>
                    <ul class="info-list">
                        <li><span>Address</span><b>{{ \App\Support\StoreAddress::line($store) }}</b></li>
                        <li><span>Phone</span><b>{{ $store->phone }}</b></li>
                        @if ($store->businessType() !== \App\Enums\BusinessType::Lodging)
                            <li><span>Minimum order</span><b>{{ $store->minOrder()->format() }}</b></li>
                        @endif
                    </ul>
                @endif
            </div>

            <div class="map-box">
                @if ($store->hasLocation())
                    <x-map.google style="height:100%" :label="'Map of '.$store->store_name"
                        :pins="\Modules\Customer\Place\Support\PlacePins::forStore($place)" />
                @else
                    {{-- No pin yet: Google's embed finds the store's own address. --}}
                    <iframe title="Map of {{ $store->store_name }}" loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade" src="{{ $place->mapEmbedUrl() }}"></iframe>
                @endif
            </div>
        </div>

        <aside class="action-card">
            <h3>Plan your visit</h3>
            <p class="status {{ $store->isOpenNow() ? 'open' : '' }}">
                {{ $store->isOpenNow() ? 'Open now' : 'Closed now' }} &middot;
                Today {{ $store->tradingHours()->todayLabel() }}
            </p>
            <x-shop.directions class="act primary" :url="$place->directionsUrl()" :name="$store->store_name" />
            <a class="act" href="tel:{{ preg_replace('/[^0-9+]/', '', (string) $store->phone) }}">Call this place</a>
            <a class="act" href="{{ route('customer.store', ['id' => $store->id]) }}" wire:navigate>Shop this store</a>
            <div class="act-row">
                <livewire:customer.engagement.favourite-store-button :seller-id="$store->id" :key="'favourite-'.$store->id" />
                <button type="button" class="act share" x-data
                    x-on:click="navigator.share ? navigator.share({ title: @js($store->store_name), url: location.href }).catch(() => {}) : navigator.clipboard.writeText(location.href).then(() => notify('Link copied.'))">
                    Share
                </button>
            </div>
        </aside>
    </div>

    @if ($related->isNotEmpty())
        <section class="related">
            <div class="sectionhead">
                <div>
                    <div class="kicker">Around here</div>
                    <h2>Places you may also like</h2>
                </div>
            </div>
            <div class="related-grid">
                @foreach ($related as $other)
                    {{-- The name's link covers the whole card; the directions link lies above it. --}}
                    <article class="rel" wire:key="rel-{{ $other->store->id }}">
                        <img src="{{ $other->store->smallCoverUrl() ?? asset('assets/customer/placeholder.svg') }}" alt="" loading="lazy">
                        <a class="rel-name" href="{{ route('customer.place', ['id' => $other->store->id]) }}" wire:navigate>{{ $other->store->store_name }}</a>
                        <span>{{ $other->store->category?->name }}{{ $other->distanceLabel() ? ' · '.$other->distanceLabel() : '' }}</span>
                        <x-shop.directions class="rel-directions" :url="$other->directionsUrl()" :name="$other->store->store_name" />
                    </article>
                @endforeach
            </div>
        </section>
    @endif
</main>

<x-map.scripts />
@include('customer::place.details-styles')
