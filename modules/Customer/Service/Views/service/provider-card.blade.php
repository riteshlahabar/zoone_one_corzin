{{--
    One provider card (`<article class="provider">` of the service listing design).
    The cover is the first listed service's own photo, else the placeholder.
    The name's link covers the card (shell.card-link-css) and opens the shop's
    page, where all of them are, as View services does.
    Expects: $provider (Seller with from_price_paise), $services, $rating, $distance
--}}
@php($cover = collect($services)->lazy()->map(fn ($service) => \App\Support\ItemPhotoUrl::small($service->image_path))->filter()->first())
<article class="provider card-opens" wire:key="provider-{{ $provider->id }}">
    <div class="provider-img">
        <img src="{{ $cover ?? asset('assets/customer/placeholder.svg') }}" alt="{{ $provider->store_name }}" loading="lazy">
        <span class="tag">&check; VERIFIED</span>
    </div>
    <div class="provider-body">
        <div class="provider-type">{{ $provider->category?->name ?? 'Services' }}</div>
        <h3><a class="card-link" href="{{ route('customer.store', ['id' => $provider->id]) }}" wire:navigate>{{ $provider->store_name }}</a></h3>
        <div class="provider-meta">
            @if ($rating && ! $rating->isUnrated())
                <span class="rating">&#9733; {{ number_format($rating->average, 1) }}</span>
            @else
                <span>New provider</span>
            @endif
            @if ($distance)
                <span>&bull; {{ $distance }}</span>
            @endif
            <span>&bull; {{ $provider->isOpenNow() ? 'Open now' : $provider->city }}</span>
        </div>
        @includeWhen($services !== [], 'customer::service.service-rows')
        <div class="provider-foot">
            <div class="price">@if ((int) $provider->from_price_paise > 0) Services from <b>{{ \App\Support\Money::fromPaise((int) $provider->from_price_paise)->format() }}</b> @else <b>Request Quote</b> @endif</div>
            <a class="book" href="{{ route('customer.store', ['id' => $provider->id]) }}" wire:navigate tabindex="-1">View services</a>
        </div>
        <x-shop.directions class="provider-directions" :url="$provider->directionsUrl()" :name="$provider->store_name" />
    </div>
</article>
