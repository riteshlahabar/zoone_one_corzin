{{--
    What is in the order. The design showed two vendors in one checkout; one
    cart is one store, so there is exactly one vendor block here and the
    multi-store case is the basket chooser above.

    Line figures are PricedLine's — Money, integer paise, formatted by
    Money::format(). Nothing here adds anything up.
--}}
<div class="panel ckcard">
    <div class="cardhead">
        <h2>3. Order summary</h2>
        <span class="hint">
            {{ $priced->quantity() }}
            {{ \Illuminate\Support\Str::plural('unit', $priced->quantity()) }} ·
            {{ count($priced->lines) }}
            {{ \Illuminate\Support\Str::plural('line', count($priced->lines)) }}
        </span>
    </div>

    <div class="vendor">
        <div class="vendorname">
            @if (Route::has('customer.store'))
                <a href="{{ route('customer.store', ['id' => $cart->seller_id]) }}">
                    {{ $cart->seller->store_name }}
                </a>
            @else
                {{ $cart->seller->store_name }}
            @endif
        </div>

        @foreach ($priced->lines as $line)
            <div class="product" wire:key="line-{{ $line->cartLineId }}">
                @if (\Illuminate\Support\Str::startsWith((string) $line->item->image_path, ['http://', 'https://']))
                    <img class="thumb" src="{{ $line->item->image_path }}" alt="{{ $line->item->name }}">
                @else
                    {{-- No public URL convention exists for a stored item image. --}}
                    <span class="thumb ckthumb" aria-hidden="true">
                        {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($line->item->name, 0, 1)) }}
                    </span>
                @endif

                <div class="prodinfo">
                    <strong>{{ $line->item->name }}</strong>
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

    @if ($priced->hasUnavailableLines())
        <div class="blocked">
            Some lines are no longer buyable and are left out of the total. Remove them in
            your <a href="{{ route('customer.cart') }}">basket</a> before placing this order.
        </div>
    @endif

    <div class="deliverynote">
        &check; Placing this order reserves nothing until payment is confirmed.
        You will see its status on the order page straight away.
    </div>
</div>
