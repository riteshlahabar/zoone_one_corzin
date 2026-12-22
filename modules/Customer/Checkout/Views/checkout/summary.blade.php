{{--
    One store's part of the checkout: how it arrives, what is in it, and its
    own figures. Line figures are PricedLine's Money; nothing here adds
    anything up except formatting the store's quote.
--}}
<div class="panel ckcard" wire:key="store-{{ $cart->id }}">
    <div class="cardhead">
        <h2>
            @if (Route::has('customer.store'))
                <a href="{{ route('customer.store', ['id' => $cart->seller_id]) }}">{{ $cart->seller->store_name }}</a>
            @else
                {{ $cart->seller->store_name }}
            @endif
        </h2>
        <span class="hint">
            {{ $priced->quantity() }} {{ \Illuminate\Support\Str::plural('unit', $priced->quantity()) }} ·
            one order
        </span>
    </div>

    @include('customer::checkout.fulfilment')

    <div class="vendor">
        @foreach ($priced->selectedLines() as $line)
            <div class="product" wire:key="line-{{ $line->cartLineId }}">
                @php($photo = \App\Support\ItemPhotoUrl::smallForItem($line->item))
                @if ($photo !== null)
                    <img class="thumb" src="{{ $photo }}" alt="{{ $line->item->name }}" loading="lazy">
                @else
                    <span class="thumb ckthumb" aria-hidden="true">
                        {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($line->item->name, 0, 1)) }}
                    </span>
                @endif

                <div class="prodinfo">
                    <strong>{{ $line->item->name }}</strong>
                    @if (filled($line->item->unit_label))
                        <span data-line-option>{{ $line->item->unit_label }}</span>
                    @endif
                    <span>
                        Qty {{ $line->quantity }} &middot; {{ $line->unitPrice->format() }} each
                        @if (! $line->isAvailable())
                            &middot; <em class="ckgone">{{ $line->unavailableReason }}</em>
                        @endif
                    </span>
                </div>

                <div class="prodprice">{{ $line->lineTotal->format() }}</div>
            </div>
        @endforeach
    </div>

    @include('customer::shell.coupon-box')

    <div class="sumline">
        <span>Items</span>
        <strong>{{ $priced->itemsTotal->format() }}</strong>
    </div>
    <div class="sumline">
        <span>Delivery charges</span>
        <strong>{{ \App\Support\DeliveryText::charge($type, $priced->deliveryFee) }}</strong>
    </div>
    @if ($coupon !== null)
        <div @class(['sumline', 'discount' => $coupon->applies()])>
            <span>Coupon {{ $coupon->coupon->code }}</span>
            <strong>{{ $coupon->applies() ? '− '.$discount->format() : 'Not applied' }}</strong>
        </div>
        @unless ($coupon->applies())
            <div class="blocked">
                Coupon {{ $coupon->coupon->code }} does not apply to this order. Remove it above to order without it.
            </div>
        @endunless
    @endif
    <div class="sumline">
        <span>{{ $cart->seller->store_name }} total</span>
        <strong>{{ $payable->format() }}</strong>
    </div>

    @unless ($priced->meetsMinimum())
        <div class="blocked">
            Add {{ $priced->shortfall()->format() }} more from {{ $cart->seller->store_name }} to meet the minimum order requirement.
            Only your ticked products count: tick or add more in your <a href="{{ route('customer.cart') }}">cart</a>.
        </div>
    @endunless

    @if ($priced->hasUnavailableLines())
        <div class="blocked">
            Some ticked lines are no longer buyable and are left out of the total. Untick or remove
            them in your <a href="{{ route('customer.cart') }}">basket</a> before placing this order.
        </div>
    @endif
</div>
