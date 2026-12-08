{{--
    One provider card (`<article class="provider">` of the service listing design).
    The cover keeps the design's placeholder photo: sellers have no image column.
    Expects: $provider (Seller with from_price_paise), $services, $rating, $distance
--}}
@php($first = $services[0] ?? null)
<article class="provider">
    <div class="provider-img">
        <img src="https://images.unsplash.com/photo-1581578731548-c64695cc6952?w=700" alt="{{ $provider->store_name }}" loading="lazy">
        <span class="tag">&check; VERIFIED</span>
    </div>
    <div class="provider-body">
        <div class="provider-type">{{ $provider->superCategory?->name ?? 'Services' }}</div>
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
            <div class="price">Services from <b>{{ \App\Support\Money::fromPaise((int) $provider->from_price_paise)->format() }}</b></div>
            @if ($first)
                <a class="book" href="{{ route('customer.services.show', ['id' => $first['id']]) }}" wire:navigate>View services</a>
            @endif
        </div>
    </div>
</article>
