{{--
    `/places/{id}` — one place.

    Content is the <main> of the design's place details page. The gallery
    and description photos are Unsplash placeholders (no image column). The
    Reviews tab shows the aggregate rating only: reviews are written from
    delivered orders and there is no public review list yet. Page CSS lives
    in place.details-styles, scoped to #placeDetails.

    Expects: $place, $store, $related
--}}
<main id="placeDetails" class="wrap">
    <div class="breadcrumb">
        <a href="{{ route('customer.home') }}" wire:navigate>Home</a> &nbsp;&rsaquo;&nbsp;
        <a href="{{ route('customer.places') }}" wire:navigate>Nearby Places</a> &nbsp;&rsaquo;&nbsp;
        <b>{{ $store->store_name }}</b>
    </div>

    <section class="gallery">
        <img class="main-img" src="https://images.unsplash.com/photo-1604719312566-8912e9227c6a?w=1100"
            alt="{{ $store->store_name }}">
        <img src="https://images.unsplash.com/photo-1542838132-92c53300491e?w=600" alt="" loading="lazy">
        <img src="https://images.unsplash.com/photo-1441986300917-64674bd600d8?w=600" alt="" loading="lazy">
    </section>

    <div class="detail-layout">
        <div>
            <div class="title-row">
                <div>
                    <span class="listed">&check; LISTED BUSINESS</span>
                    <h1>{{ $store->store_name }}</h1>
                    <span class="type">{{ $store->superCategory?->name }}</span>
                </div>
            </div>

            <div class="chips">
                <span class="chip rating">&#9733; {{ $place->rating->label() }}</span>
                @if ($place->distanceLabel() !== null)
                    <span class="chip">&#8982; {{ $place->distanceLabel() }} away</span>
                @endif
                @if ($store->isOpenNow())
                    <span class="chip open">&bull; Open until {{ substr((string) $store->closes_at, 0, 5) }}</span>
                @else
                    <span class="chip">&bull; Closed now</span>
                @endif
                <span class="chip">&#9635; {{ $store->delivery_type->label() }}</span>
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
                        <li><span>Every day</span><b>{{ substr((string) $store->opens_at, 0, 5) }} &ndash;
                            {{ substr((string) $store->closes_at, 0, 5) }}</b></li>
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
                    <p class="about">{{ $store->store_name }} is a {{ strtolower((string) $store->superCategory?->name) ?: 'local' }}
                        business in {{ $store->city }}, listed and verified on ZOONE ONE.</p>
                    <ul class="info-list">
                        <li><span>Address</span><b>{{ $store->address_line }}, {{ $store->city }}, {{ $store->state }} {{ $store->pincode }}</b></li>
                        <li><span>Phone</span><b>{{ $store->phone }}</b></li>
                        <li><span>Minimum order</span><b>{{ $store->minOrder()->format() }}</b></li>
                    </ul>
                @endif
            </div>

            <div class="map-box">
                <iframe title="Map of {{ $store->store_name }}" loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade" src="{{ $place->mapEmbedUrl() }}"></iframe>
            </div>
        </div>

        <aside class="action-card">
            <h3>Plan your visit</h3>
            <p class="status {{ $store->isOpenNow() ? 'open' : '' }}">
                {{ $store->isOpenNow() ? 'Open now' : 'Closed now' }} &middot;
                {{ substr((string) $store->opens_at, 0, 5) }} &ndash; {{ substr((string) $store->closes_at, 0, 5) }}
            </p>
            <a class="act primary" target="_blank" rel="noopener noreferrer"
                href="{{ $place->directionsUrl() }}">Get Directions</a>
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
                    <a class="rel" href="{{ route('customer.place', ['id' => $other->store->id]) }}" wire:navigate
                        wire:key="rel-{{ $other->store->id }}">
                        <img src="https://images.unsplash.com/photo-1542838132-92c53300491e?w=500" alt="" loading="lazy">
                        <b>{{ $other->store->store_name }}</b>
                        <span>{{ $other->store->superCategory?->name }}{{ $other->distanceLabel() ? ' · '.$other->distanceLabel() : '' }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</main>

@include('customer::place.details-styles')
