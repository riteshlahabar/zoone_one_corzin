{{--
    Price details. Every figure is CartPricer's, recomputed on this render; the
    grand total is recomputed again inside PlaceOrderAction from the line
    snapshots, so what is printed here is a quote and never the input to
    anything. The coupon line is BasketCoupon's quote; PlaceOrderAction
    re-checks it. Prices are GST-inclusive, so there is no Taxes line.
--}}
<div class="panel ckcard">
    <h2>Price details</h2>

    <div class="sumline">
        <span>Items subtotal</span>
        <strong>{{ $priced->itemsTotal->format() }}</strong>
    </div>

    <div class="sumline">
        <span>{{ $isDelivery ? 'Delivery charges' : 'Collection' }}</span>
        <strong>
            {{ $priced->deliveryFee->isZero() ? 'Free' : $priced->deliveryFee->format() }}
        </strong>
    </div>

    @php($discount = $coupon?->discount ?? \App\Support\Money::zero())
    @php($payable = $priced->grandTotal->subtract($discount))
    @if ($coupon !== null)
        <div class="sumline discount">
            <span>Coupon {{ $coupon->coupon->code }}</span>
            <strong>{{ $coupon->applies() ? '− '.$discount->format() : 'Not applied' }}</strong>
        </div>
        @unless ($coupon->applies())
            <div class="blocked">
                {{ $coupon->problem }} Remove it in your
                <a href="{{ route('customer.cart') }}">basket</a> to order without it.
            </div>
        @endunless
    @endif

    @unless ($priced->meetsMinimum())
        <div class="sumline">
            <span>Store minimum {{ $priced->minOrder->format() }}</span>
            <strong class="ckshort">Add {{ $priced->shortfall()->format() }}</strong>
        </div>
    @endunless

    <div class="sumline total">
        <span>Total payable</span>
        <strong>{{ $payable->format() }}</strong>
    </div>

    <button type="button" class="place" wire:click="placeOrder" wire:loading.attr="disabled"
        @disabled(! $priced->meetsMinimum() || $priced->hasUnavailableLines() || ($coupon !== null && ! $coupon->applies()))>
        <span wire:loading.remove wire:target="placeOrder">
            Place order &middot; {{ $payable->format() }}
        </span>
        <span wire:loading wire:target="placeOrder">Placing your order&hellip;</span>
    </button>

    <div class="secure">
        <span>&#9635; Secure checkout</span><br>
        Nothing is charged online — you pay the store on delivery or pickup.
    </div>
</div>

<div class="panel ckcard helpcard">
    <b>Need help with your order?</b>
    <p>Our support team is here to help with delivery, payment or order questions.</p>
    <a class="textlink" href="mailto:support@zooneone.com">Contact support &rarr;</a>
</div>
