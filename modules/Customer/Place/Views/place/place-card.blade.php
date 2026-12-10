{{--
    One place card. The image is the store cover, or the design's placeholder
    when it has none. Distance shows only when it was measured.

    Expects: $place (App\Support\NearbyPlace)
--}}
@php($store = $place->store)
<article class="place" wire:key="place-{{ $store->id }}">
    <div class="place-img">
        <img src="{{ $store->coverUrl() ?? 'https://images.unsplash.com/photo-1604719312566-8912e9227c6a?w=600' }}"
            alt="{{ $store->store_name }}" loading="lazy">
        @if ($store->isOpenNow())
            <span class="badge">OPEN NOW</span>
        @endif
    </div>
    <div class="place-body">
        <h3>{{ $store->store_name }}</h3>
        <span class="type">{{ $store->superCategory?->name }}</span>
        <div class="place-meta">
            <span class="rating">&#9733; {{ $place->rating->label() }}</span>
            @if ($place->distanceLabel() !== null)
                <span>&middot; {{ $place->distanceLabel() }} away</span>
            @else
                <span>&middot; {{ $store->city }} {{ $store->pincode }}</span>
            @endif
        </div>
        <div class="place-actions">
            <a class="ghost" target="_blank" rel="noopener noreferrer"
                href="{{ $place->directionsUrl() }}">Directions</a>
            <a class="solid" href="{{ route('customer.place', ['id' => $store->id]) }}"
                wire:navigate>View details</a>
        </div>
    </div>
</article>
