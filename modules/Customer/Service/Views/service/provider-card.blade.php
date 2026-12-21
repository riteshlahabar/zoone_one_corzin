{{--
    One provider card (`<article class="provider">` of the service listing design).
    The cover is the first listed service's own photo, else the placeholder.
    Expects: $provider (Seller with from_price_paise), $services, $rating, $distance
--}}
@php($first = $services[0] ?? null)
@php($cover = collect($services)->lazy()->map(fn ($s) => \App\Support\ItemPhotoUrl::small($s['image_path'] ?? null))->filter()->first())
<article class="provider">
    <div class="provider-img">
        <img src="{{ $cover ?? asset('assets/customer/placeholder.svg') }}" alt="{{ $provider->store_name }}" loading="lazy">
        <span class="tag">&check; VERIFIED</span>
    </div>
    <div class="provider-body">
        <div class="provider-type">{{ $provider->category?->name ?? 'Services' }}</div>
        <h3>{{ $provider->store_name }}</h3>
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
        @if (count($services) > 1)
            <div class="chips">
                @foreach (array_slice($services, 0, 3) as $service)
                    <a href="{{ route('customer.services.show', ['id' => $service['id']]) }}" wire:navigate>{{ $service['name'] }}</a>
                @endforeach
            </div>
        @endif
        <div class="provider-foot">
            <div class="price">@if ((int) $provider->from_price_paise > 0) Services from <b>{{ \App\Support\Money::fromPaise((int) $provider->from_price_paise)->format() }}</b> @else <b>Request Quote</b> @endif</div>
            @if ($first)
                <a class="book" href="{{ route('customer.services.show', ['id' => $first['id']]) }}" wire:navigate>View services</a>
            @endif
        </div>
        <x-shop.directions class="provider-directions" :url="$provider->directionsUrl()" :name="$provider->store_name" />
    </div>
</article>
