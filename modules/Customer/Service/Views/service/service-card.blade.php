{{--
    One service on `/services` (`<article class="provider">` of the service
    listing design), with its own photo, else the placeholder. The name's link
    covers the card (shell.card-link-css) and opens the service's page; the
    shop's name opens the shop's page.
    Expects: $service (Item of ServiceRepository::serviceDirectoryQuery()), $rating, $distance
--}}
@php($shop = $service->seller)
<article class="provider card-opens" wire:key="service-{{ $service->id }}">
    <div class="provider-img">
        <img src="{{ \App\Support\ItemPhotoUrl::small($service->image_path) ?? asset('assets/customer/placeholder.svg') }}" alt="{{ $service->name }}" loading="lazy">
        <span class="tag">&check; VERIFIED</span>
        @include('customer::engagement.card-heart', ['itemId' => $service->id])
        @include('customer::engagement.share-button', ['name' => $service->name, 'url' => $service->publicUrl()])
    </div>
    <div class="provider-body">
        <div class="provider-type">{{ $service->category->name }}</div>
        <h3><a class="card-link" href="{{ $service->publicUrl() }}" wire:navigate>{{ $service->name }}</a></h3>
        <a class="cardshop" href="{{ route('customer.store', ['id' => $shop->id]) }}" wire:navigate>{{ $shop->store_name }}</a>
        <div class="provider-meta">
            @if ($rating && ! $rating->isUnrated())
                <span class="rating">&#9733; {{ number_format($rating->average, 1) }}</span>
            @else
                <span>New provider</span>
            @endif
            @if ($distance)
                <span>&bull; {{ $distance }}</span>
            @endif
            <span>&bull; {{ $shop->isOpenNow() ? 'Open now' : $shop->city }}</span>
        </div>
        <div class="provider-foot">
            @include('customer::service.card-offer')
        </div>
        <x-shop.directions class="provider-directions" :url="$shop->directionsUrl()" :name="$shop->store_name" />
    </div>
</article>
