{{--
    How the order is received. The design's card 4 was "Payment method"; its
    markup is reused here for the one choice that is real in this build, because
    DeliveryType is a column on `orders` and a payment method is not.

    Only the options Seller::offers() returns are rendered, so a delivery-only
    store never shows a pickup radio.
--}}
<div class="panel ckcard">
    <div class="cardhead">
        <h2>1. How you'll get it</h2>
        <span class="hint">
            @if (count($options) > 1)
                {{ $cart->seller->store_name }} offers both
            @else
                Set by {{ $cart->seller->store_name }}
            @endif
        </span>
    </div>

    @foreach ($options as $option)
        <button type="button"
            class="payment {{ $option->value === $fulfilment ? 'chosen' : '' }}"
            wire:click="chooseFulfilment('{{ $option->value }}')"
            wire:key="fulfilment-{{ $option->value }}">
            <i class="radio"></i>
            <span>
                @if ($option === \App\Enums\DeliveryType::Pickup)
                    <strong>Collect it yourself</strong>
                    <small>
                        Pick it up at {{ $cart->seller->address_line }},
                        {{ $cart->seller->city }} {{ $cart->seller->pincode }} — no delivery fee.
                        Usually ready in about {{ $cart->seller->prep_minutes }} min.
                    </small>
                @else
                    <strong>{{ $cart->seller->store_name }} delivers it</strong>
                    <small>
                        Delivered from the store to a saved address.
                        @if ($cart->seller->deliveryFee()->isZero())
                            This store delivers free.
                        @else
                            Delivery fee {{ $cart->seller->deliveryFee()->format() }}.
                        @endif
                    </small>
                @endif
            </span>
        </button>
    @endforeach
</div>
