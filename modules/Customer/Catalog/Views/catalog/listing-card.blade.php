{{--
    One product card in the listing grid. `$card` is the flat array
    Concerns\BuildsListingCards built, so nothing here reaches into a model and
    no rupee figure is assembled in Blade.
--}}
<article class="product-card">
    <div class="product-image">
        @if ($card['url'])
            <a href="{{ $card['url'] }}" tabindex="-1" aria-hidden="true">
                <img loading="lazy" src="{{ $card['photo'] }}" alt="{{ $card['name'] }}">
            </a>
        @else
            <img loading="lazy" src="{{ $card['photo'] }}" alt="{{ $card['name'] }}">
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
            <span class="price">{{ $card['price'] }}</span>
            <span class="unit">{{ $card['unit'] }}</span>
        </div>
        <button class="add-cart" type="button"
            wire:click="addToCart({{ $card['id'] }})"
            wire:loading.attr="disabled"
            wire:target="addToCart({{ $card['id'] }})">
            &#65291; Add to Cart
        </button>
        <div class="delivery">&#8982; Sold by {{ $card['store'] }}</div>
    </div>
</article>
