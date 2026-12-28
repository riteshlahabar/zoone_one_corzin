{{--
    One store card in the directory grid.

    Markup from `zoone_one_vendor_store_listing.html` (the <article class="store">
    block). The rating badge, the favourite button and the "800 m away" meta are
    dropped: there is no pin for a guest. The cover is the seller's own image,
    or the neutral placeholder when it has none; the logo falls back to the
    store's initial.

    A lodge that can be booked also gets Book Now, which opens its dates.

    The name's link covers the card (shell.card-link-css), so "Visit store" is
    no second Tab stop.

    Expects: $store, $bestOffers (seller id => its best live offer) and
    $takingRooms (the ids of the lodges on the page that can be booked)
--}}
<article class="store card-opens">
    <div class="cover">
        <img src="{{ $store->smallCoverUrl() ?? asset('assets/customer/placeholder.svg') }}"
            alt="{{ $store->store_name }} storefront" loading="lazy">
        <span class="cover-badge">&check; VERIFIED STORE</span>
        @include('customer::store.offer-badge', ['offer' => $bestOffers[$store->id] ?? null])
    </div>

    <div class="store-content">
        <div class="store-heading">
            @if ($store->logoUrl())
                <img class="storelogo" src="{{ $store->smallLogoUrl() }}" alt="{{ $store->store_name }} logo" loading="lazy">
            @else
                <span class="storelogo" aria-hidden="true">{{ mb_strtoupper(mb_substr($store->store_name, 0, 1)) }}</span>
            @endif
            <div>
                <h3><a class="card-link" href="{{ route('customer.store', ['id' => $store->id]) }}" wire:navigate>{{ $store->store_name }}</a></h3>
                <span class="type">{{ $store->category?->name }}</span>
            </div>
            @if ($store->isOpenNow())
                <span class="statetag open">&bull; Open now</span>
            @else
                <span class="statetag shut">&bull; Closed</span>
            @endif
        </div>

        <div class="meta">
            <span>&#8982; {{ $store->city }} &middot; {{ $store->pincode }}</span>
            @if (\App\Support\DeliveryText::appliesTo($store))
                <span>&#9635; {{ $store->delivery_type->customerLabel() }}</span>
            @endif
            {{-- Weekly hours are IST times-of-day, not dates: no conversion. --}}
            <span>&#9711; {{ $store->tradingHours()->todayLabel() }}</span>
            @if (\App\Support\DeliveryText::appliesTo($store))
                <span>&#9201; Ready in ~{{ $store->prep_minutes }} min</span>
            @endif
        </div>

        {{-- A service is booked, not ordered: no minimum order or delivery line. --}}
        @if (\App\Support\DeliveryText::appliesTo($store))
            <div class="moneyline">
                <span>Minimum order <b>{{ $store->minOrder()->format() }}</b></span>
                <span>
                    <b @class(['freefee' => $store->deliveryFee()->isZero()])>{{ \App\Support\DeliveryText::forStore($store) }}</b>
                </span>
            </div>
        @endif

        @php($takesRooms = in_array((int) $store->id, $takingRooms, true))
        <div @class(['store-actions', 'takes-rooms' => $takesRooms])>
            @if ($takesRooms)
                <a class="view" href="{{ route('customer.lodging.book', ['id' => $store->id]) }}" wire:navigate
                    aria-label="Book Now {{ $store->store_name }}">Book Now</a>
            @endif
            <a class="{{ $takesRooms ? 'direction' : 'view' }}" href="{{ route('customer.store', ['id' => $store->id]) }}"
                wire:navigate tabindex="-1">Visit store &#8599;</a>
            <x-shop.directions class="direction" :url="$store->directionsUrl()" :name="$store->store_name" />
        </div>
    </div>
</article>
