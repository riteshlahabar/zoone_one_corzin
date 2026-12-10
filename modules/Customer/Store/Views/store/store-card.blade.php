{{--
    One store card in the directory grid.

    Markup from `zoone_one_vendor_store_listing.html` (the <article class="store">
    block). The rating badge, the favourite button and the "800 m away" meta are
    dropped: there is no pin for a guest. The cover is the seller's own image,
    or the design's Unsplash photo as a placeholder when it has none; the logo
    falls back to the store's initial.

    Expects: $store
--}}
<article class="store">
    <div class="cover">
        <img src="{{ $store->coverUrl() ?? 'https://images.unsplash.com/photo-1542838132-92c53300491e?w=700' }}"
            alt="{{ $store->store_name }} storefront" loading="lazy">
        <span class="cover-badge">&check; VERIFIED STORE</span>
    </div>

    <div class="store-content">
        <div class="store-heading">
            @if ($store->logoUrl())
                <img class="storelogo" src="{{ $store->logoUrl() }}" alt="{{ $store->store_name }} logo" loading="lazy">
            @else
                <span class="storelogo" aria-hidden="true">{{ mb_strtoupper(mb_substr($store->store_name, 0, 1)) }}</span>
            @endif
            <div>
                <h3>{{ $store->store_name }}</h3>
                <span class="type">{{ $store->superCategory?->name }}</span>
            </div>
            @if ($store->isOpenNow())
                <span class="statetag open">&bull; Open now</span>
            @else
                <span class="statetag shut">&bull; Closed</span>
            @endif
        </div>

        <div class="meta">
            <span>&#8982; {{ $store->city }} &middot; {{ $store->pincode }}</span>
            <span>&#9635; {{ $store->delivery_type->label() }}</span>
            {{-- Weekly hours are IST times-of-day, not dates: no conversion. --}}
            <span>&#9711; {{ $store->tradingHours()->todayLabel() }}</span>
            <span>&#9201; Ready in ~{{ $store->prep_minutes }} min</span>
        </div>

        <div class="moneyline">
            <span>Minimum order <b>{{ $store->minOrder()->format() }}</b></span>
            <span>
                @if ($store->deliveryFee()->isZero())
                    <b class="freefee">Free delivery</b>
                @else
                    Delivery <b>{{ $store->deliveryFee()->format() }}</b>
                @endif
            </span>
        </div>

        <div class="store-actions">
            <a class="view" href="{{ route('customer.store', ['id' => $store->id]) }}"
                wire:navigate>Visit store &#8599;</a>
            <a class="direction" target="_blank" rel="noopener noreferrer"
                href="https://www.google.com/maps/search/?api=1&amp;query={{ urlencode($store->lat.','.$store->lng) }}">
                Directions
            </a>
        </div>
    </div>
</article>
