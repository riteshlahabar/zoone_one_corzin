{{--
    The buy row: quantity stepper, Add to Cart, Buy Now.

    Quantity is the only number that crosses the wire. No price, no line total
    and no item id is posted — the component already knows which row it loaded,
    and AddToCartAction reads the price off that row itself.
--}}
@if ($notice !== '')
    <p class="item-notice @if ($noticeFailed) failed @endif" role="status">{{ $notice }}</p>
@endif

@if ($item->hasVariants())
    <div class="info-label">Choose an option</div>
    <div class="option-row" role="radiogroup" aria-label="Choose an option">
        @foreach ($item->options() as $option)
            @php($available = $option->isSellable())
            <button type="button" role="radio" wire:key="option-{{ $option->id }}"
                class="option-chip @if ($option->id === $selected->id) active @endif"
                aria-checked="{{ $option->id === $selected->id ? 'true' : 'false' }}"
                wire:click="chooseOption({{ $option->id }})" @disabled(! $available)>
                <b>{{ $option->unit_label }}</b>
                <span>{{ $available ? $option->price()->format() : ($option->isPaused() ? 'Not available' : 'Sold out') }}</span>
                @if ($available && $option->stock_qty !== null)
                    <small class="option-stock">{{ $option->stock_qty }} in stock</small>
                @endif
            </button>
        @endforeach
    </div>
@endif

@if ($item->isPaused())
    {{-- The shop's own pause: the page opens, but nothing can be bought. --}}
    <p class="item-notice failed" role="status" data-paused>Not available right now. The shop has paused it for a while.</p>
@elseif ($soldOut)
    <p class="item-notice failed" role="status" data-sold-out>Out of stock. This product cannot be ordered right now.</p>
@else
@if ($selected->stock_qty !== null && $selected->stock_qty <= 5 && $selected->stock_qty > 0)
    <p class="low-stock-note">Only {{ $selected->stock_qty }} left</p>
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

@if ($orderCap !== null)
    <p class="low-stock-note">Limit {{ $orderCap }} per order</p>
@endif

@error('quantity')
    <span class="qty-error">{{ $message }}</span>
@enderror
@endif
