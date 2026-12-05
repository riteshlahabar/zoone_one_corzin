{{--
    The buy row: quantity stepper, Add to Cart, Buy Now.

    Quantity is the only number that crosses the wire. No price, no line total
    and no item id is posted — the component already knows which row it loaded,
    and AddToCartAction reads the price off that row itself.
--}}
@if ($notice !== '')
    <p class="item-notice @if ($noticeFailed) failed @endif" role="status">{{ $notice }}</p>
@endif

<div class="info-label">Quantity</div>

<div class="buy-row" data-field="quantity">
    <div class="qty">
        <button type="button" wire:click="step(-1)" aria-label="Reduce quantity"
            @disabled($quantity <= 1)>&minus;</button>
        <span>{{ $quantity }}</span>
        <button type="button" wire:click="step(1)" aria-label="Increase quantity"
            @disabled($quantity >= $maxQuantity)>+</button>
    </div>

    <button type="button" class="btn btn-cart" wire:click="addToCart"
        wire:loading.attr="disabled">Add to Cart</button>

    <button type="button" class="btn btn-buy" wire:click="buyNow"
        wire:loading.attr="disabled">Buy Now &#8599;</button>
</div>

@error('quantity')
    <span class="qty-error">{{ $message }}</span>
@enderror
