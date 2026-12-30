{{--
    The white card at the top of /stores/{id}: logo, name and buttons, with the
    store's details in a row of boxes below, above them the highlights of a lodge.
    On phones the buttons come last.

    Expects everything StoreProfile::render() passes; styled by profile-card-css.
--}}
@php
    $facilities = $isLodge ? \App\Lodging\Facility::listOf($store->facilities) : [];
    $distance = $reach['distance'] ?? null;
@endphp
<div class="profile-card">
    @if ($store->logoUrl())
        <img class="brandmark" src="{{ $store->smallLogoUrl() }}" alt="{{ $store->store_name }} logo">
    @else
        <span class="brandmark" aria-hidden="true">{{ mb_strtoupper(mb_substr($store->store_name, 0, 1)) }}</span>
    @endif
    <div class="identity">
        <h2>
            {{ $store->store_name }}
            <span class="verified">&check; VERIFIED BY {{ mb_strtoupper(\App\Support\BusinessName::current()) }}</span>
        </h2>
        <p>{{ $store->category?->name }}</p>
    </div>

    @if ($facilities !== [])
        <div class="highlights">
            <h3>Property highlights</h3>
            @include('customer::lodging.facilities')
        </div>
    @endif

    {{-- A lodge has rooms, not listed items, and stays are not reviewed: only the distance is left. --}}
    @if (! $isLodge || $distance !== null)
    <div class="stats">
        @unless ($isLodge)
            <div class="stat">
                <b>{{ $rating->isUnrated() ? 'New' : $rating->stars().' ★' }}</b>
                <span>{{ $rating->isUnrated() ? 'No reviews yet' : $rating->count.' '.\Illuminate\Support\Str::plural('review', $rating->count) }}</span>
            </div>
            <div class="stat">
                <b>{{ $shelfCount }}</b>
                <span>{{ \Illuminate\Support\Str::plural($listingNoun, $shelfCount) }}</span>
            </div>
        @endunless
        {{-- A service is booked, not ordered: no minimum order or preparation time. --}}
        @if ($takesOrders)
            <div class="stat">
                <b>{{ $store->minOrder()->isZero() ? 'No minimum' : $store->minOrder()->format() }}</b>
                <span>{{ $store->minOrder()->isZero() ? 'order' : 'Minimum order' }}</span>
            </div>
            <div class="stat">
                <b>{{ \App\Support\DeliveryText::offer($store) }}</b>
                <span>{{ \App\Support\DeliveryText::pickupNote($store) ?? 'How you get it' }}</span>
            </div>
            <div class="stat">
                <b>~{{ $store->prep_minutes }} min</b>
                <span>Prep time</span>
            </div>
        @endif
        @if ($distance !== null)
            <div class="stat">
                <b>{{ $distance }}</b>
                <span>From your address</span>
            </div>
        @endif
    </div>
    @endif

    <div class="profile-actions">
        @if ($takesTables)
            <a class="btn primary" href="{{ route('customer.table.book', ['id' => $store->id]) }}" wire:navigate>Book a Table</a>
            @if ($tableWithBasket)
                <a class="btn" href="{{ route('customer.table.book', ['id' => $store->id, 'food' => 'cart']) }}" data-book-table-basket>Book a table with my basket</a>
            @endif
        @endif
        @if ($takesRooms)
            <a class="btn primary" href="{{ route('customer.lodging.book', ['id' => $store->id]) }}" wire:navigate>Book Now</a>
        @endif
        {{-- Lane B: favourite this store. Nested so this page owns nothing about favourites. --}}
        <livewire:customer.engagement.favourite-store-button :seller-id="$store->id" :key="'favourite-'.$store->id" />
        <x-shop.directions class="btn primary" :url="$store->directionsUrl()" :name="$store->store_name" />
    </div>
</div>
