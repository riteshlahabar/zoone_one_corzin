{{--
    The buttons of an item's card: Add, which becomes − N + once the item is in
    the cart, and Buy Now beside it. Choose Option alone when only its
    variations sell. For a service see service.card-buttons.

    Expects: $look (the page's own button class), $itemId, $name, $url,
    $service, $quote, $variable and $quantity (how many are in the cart). The
    screen uses Cart\Livewire\Concerns\AddsFromCards, and its css includes
    cart.card-button-css.

    Also $bookable on every page that lists services but the shop's own:
    whether a booking of this service can start. One that cannot has no button.

    − and + also send the time of the tap, which the server ignores: Livewire
    joins waiting calls that are exactly alike, so without it three quick taps
    would count as one. Add and Buy Now go without it on purpose, and are
    switched off while they work: a double tap on Add adds one, and a second
    tap on Buy Now buys no more than the first.

    `held`: when the pressed button makes way for another one, the new one
    takes the keyboard focus the old one had.
--}}
@if ($service && isset($bookable))
    @includeWhen($bookable, 'customer::service.card-buttons')
@elseif ($service)
    <a class="{{ $look }}" href="{{ $url }}" wire:navigate>{{ $quote ? 'Request Quote' : 'Book Now' }}</a>
@elseif ($variable)
    <a class="{{ $look }}" href="{{ $url }}" wire:navigate>Choose Option</a>
@else
    @php($takeFocus = 'if (held && document.activeElement === document.body) $el.focus({ preventScroll: true }); held = false')
    <div class="cardbtns" wire:key="cardbtns-{{ $itemId }}">
        <div class="cardqty" x-data="{ held: false }">
            @if ($quantity > 0)
                <div class="cardstep" role="group" aria-label="{{ $name }} in your cart">
                    <button type="button" aria-label="One fewer {{ $name }}" x-on:click="held = true"
                        wire:click="takeOneOut({{ $itemId }}, $event.timeStamp)">&minus;</button>
                    <span class="cardcount" aria-live="polite">{{ $quantity }}</span>
                    <button type="button" aria-label="One more {{ $name }}" x-init="{{ $takeFocus }}"
                        wire:click="addToCart({{ $itemId }}, $event.timeStamp)">+</button>
                </div>
            @else
                <button type="button" class="{{ $look }}" aria-label="Add {{ $name }} to cart"
                    x-init="{{ $takeFocus }}" x-on:click="held = true"
                    wire:click="addToCart({{ $itemId }})"
                    wire:loading.attr="disabled" wire:target="addToCart({{ $itemId }})">Add</button>
            @endif
        </div>
        <button type="button" class="{{ $look }} cardbuy" aria-label="Buy Now {{ $name }}"
            wire:click="buyNow({{ $itemId }})"
            wire:loading.attr="disabled" wire:target="buyNow({{ $itemId }})">Buy Now</button>
    </div>
@endif
