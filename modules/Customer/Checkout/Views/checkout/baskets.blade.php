{{--
    Which basket. Shown only when the customer is holding more than one, which
    the design never had to deal with: one cart is one store, so two baskets are
    two orders and checkout has to be told which one it is placing.
--}}
@if ($baskets->count() > 1)
    <div class="panel ckcard">
        <div class="cardhead">
            <h2>Which basket</h2>
            <span class="hint">
                {{ $baskets->count() }} baskets — one per store, one order each
            </span>
        </div>

        @foreach ($baskets as $basket)
            <button type="button"
                class="payment {{ (int) $basket->id === (int) $cart->id ? 'chosen' : '' }}"
                wire:click="chooseBasket({{ $basket->id }})"
                wire:key="basket-{{ $basket->id }}">
                <i class="radio"></i>
                <span>
                    <strong>{{ $basket->seller->store_name }}</strong>
                    <small>
                        {{ $basket->lines->count() }}
                        {{ \Illuminate\Support\Str::plural('line', $basket->lines->count()) }}
                    </small>
                </span>
            </button>
        @endforeach
    </div>
@endif
