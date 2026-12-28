{{--
    One product card in the listing grid. `$card` is the flat array
    Concerns\BuildsListingCards built, so nothing here reaches into a model and
    no rupee figure is assembled in Blade. `$inCart` is AddsFromCards's
    item id => quantity.
--}}
<article class="product-card" wire:key="card-{{ $card['id'] }}">
    <div class="product-image">
        @if ($card['url'])
            <a href="{{ $card['url'] }}" tabindex="-1" aria-hidden="true">
                <img loading="lazy" src="{{ $card['photo'] }}" alt="{{ $card['name'] }}">
            </a>
        @else
            <img loading="lazy" src="{{ $card['photo'] }}" alt="{{ $card['name'] }}">
        @endif
        {{-- Products only: a service is booked, not saved for later. --}}
        @unless ($card['service'])
            @include('customer::engagement.card-heart', ['itemId' => $card['id']])
        @endunless
        @if ($card['url'])
            @include('customer::engagement.share-button', ['name' => $card['name'], 'url' => $card['url']])
        @endif
    </div>
    <div class="product-info">
        <div class="vendor">{{ $card['store'] }} &middot; {{ $card['category'] }}</div>
        <h3>
            @include('customer::catalog.food-dot', ['foodType' => $card['food']])
            @if ($card['url'])
                <a href="{{ $card['url'] }}">{{ $card['name'] }}</a>
            @else
                {{ $card['name'] }}
            @endif
        </h3>
        <div class="price-row">
            @include('customer::catalog.price-tag', ['tag' => $card['tag']])
            <span class="unit">{{ $card['unit'] }}</span>
        </div>
        {{-- Point 53: the action that fits the listing. --}}
        @include('customer::cart.card-button', [
            'look' => 'add-cart',
            'itemId' => $card['id'],
            'name' => $card['name'],
            'url' => $card['url'],
            'service' => $card['service'],
            'quote' => $card['tag']->quote,
            'variable' => $card['variable'],
            'quantity' => $inCart[$card['id']] ?? 0,
        ])
        <div class="delivery">&#8982; Sold by {{ $card['store'] }}</div>
    </div>
</article>
