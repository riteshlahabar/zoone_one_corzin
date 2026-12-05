{{--
    One store card in the directory grid.

    Markup from `zoone_one_vendor_store_listing.html` (the <article class="store">
    block). The rating badge, the favourite button and the "800 m away" meta are
    dropped: there is no reviews table, no wishlist screen and no pin for a
    guest. What is left is every fact the sellers table actually holds.

    The cover image keeps the design's Unsplash URL as a placeholder — sellers
    have no image column and no media table was invented for one.

    Expects: $store
--}}
<article class="store">
    <div class="cover">
        <img src="https://images.unsplash.com/photo-1542838132-92c53300491e?w=700"
            alt="{{ $store->store_name }} storefront" loading="lazy">
        <span class="cover-badge">&check; VERIFIED STORE</span>
    </div>

    <div class="store-content">
        <div class="store-heading">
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
            {{-- A trading window is an IST time-of-day, not a date: it needs no
                 timezone conversion, only HH:mm from the time column. --}}
            <span>&#9711; {{ substr((string) $store->opens_at, 0, 5) }} &ndash;
                {{ substr((string) $store->closes_at, 0, 5) }}</span>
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
