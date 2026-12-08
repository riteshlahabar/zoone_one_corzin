{{--
    Price details. Every figure is CartPricer's, recomputed on this render; the
    grand total is recomputed again inside PlaceOrderAction from the line
    snapshots, so what is printed here is a quote and never the input to
    anything. The design's Discount and Taxes lines are absent — there is no
    discount and no tax column anywhere in this domain.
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

    @unless ($priced->meetsMinimum())
        <div class="sumline">
            <span>Store minimum {{ $priced->minOrder->format() }}</span>
            <strong class="ckshort">Add {{ $priced->shortfall()->format() }}</strong>
        </div>
    @endunless

    <div class="sumline total">
        <span>Total payable</span>
        <strong>{{ $priced->grandTotal->format() }}</strong>
    </div>

    <button type="button" class="place" wire:click="placeOrder" wire:loading.attr="disabled"
        @disabled(! $priced->meetsMinimum() || $priced->hasUnavailableLines())>
        <span wire:loading.remove wire:target="placeOrder">
            Place order &middot; {{ $priced->grandTotal->format() }}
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
