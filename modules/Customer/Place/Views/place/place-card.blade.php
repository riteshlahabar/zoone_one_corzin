{{--
    One place card. The image is the store cover, or the neutral placeholder
    when it has none. Distance shows only when it was measured, and a card
    without one says so on a list with distances.

    Expects: $place (App\Support\NearbyPlace), $measured
--}}
@php($store = $place->store)
<article class="place" wire:key="place-{{ $store->id }}">
    <div class="place-img">
        <img src="{{ $store->smallCoverUrl() ?? asset('assets/customer/placeholder.svg') }}"
            alt="{{ $store->store_name }}" loading="lazy">
        @if ($store->isOpenNow())
            <span class="badge">OPEN NOW</span>
        @endif
    </div>
    <div class="place-body">
        <h3>{{ $store->store_name }}</h3>
        <span class="type">{{ $store->category?->name }}</span>
        <div class="place-meta">
            <span class="rating">&#9733; {{ $place->rating->label() }}</span>
            @if ($place->distanceLabel() !== null)
                <span>&middot; {{ $place->distanceLabel() }} away</span>
            @else
                <span>&middot; {{ $store->city }} {{ $store->pincode }}{{ $measured ? ' · Distance not known' : '' }}</span>
            @endif
        </div>
        <div class="place-actions">
            <x-shop.directions class="ghost" :url="$place->directionsUrl()" :name="$store->store_name" />
            <a class="solid" href="{{ route('customer.place', ['id' => $store->id]) }}"
                wire:navigate>View details</a>
        </div>
    </div>
</article>
