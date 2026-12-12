{{--
    How one store's order is received. Only the options Seller::offers()
    returns are rendered, so a delivery-only store never shows a pickup radio.
--}}
@foreach ($options as $option)
    <button type="button"
        class="payment {{ $option === $type ? 'chosen' : '' }}"
        wire:click="chooseFulfilment({{ $cart->id }}, '{{ $option->value }}')"
        wire:key="fulfilment-{{ $cart->id }}-{{ $option->value }}">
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
                    Delivered from the store to your address.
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
