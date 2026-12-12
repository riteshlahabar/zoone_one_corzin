{{--
    Price details across every store. Each figure is a sum of the stores'
    quotes; each order is priced again inside PlaceOrderAction, so what is
    printed here is a quote and never the input to anything. Prices are
    GST-inclusive, so there is no Taxes line.
--}}
<div class="panel ckcard">
    <h2>Price details</h2>

    <div class="sumline">
        <span>Items subtotal</span>
        <strong>{{ $checkout['itemsTotal']->format() }}</strong>
    </div>

    <div class="sumline">
        <span>Delivery charges</span>
        <strong>{{ $checkout['deliveryFee']->isZero() ? 'Free' : $checkout['deliveryFee']->format() }}</strong>
    </div>

    @unless ($checkout['discount']->isZero())
        <div class="sumline discount">
            <span>Coupon discounts</span>
            <strong>− {{ $checkout['discount']->format() }}</strong>
        </div>
    @endunless

    <div class="sumline total">
        <span>Total payable</span>
        <strong>{{ $checkout['payable']->format() }}</strong>
    </div>

    <button type="button" class="place" wire:click="placeOrder" wire:loading.attr="disabled"
        @disabled(! $checkout['ready'])>
        <span wire:loading.remove wire:target="placeOrder">
            {{ count($checkout['stores']) > 1 ? 'Place '.count($checkout['stores']).' orders' : 'Place order' }}
            &middot; {{ $checkout['payable']->format() }}
        </span>
        <span wire:loading wire:target="placeOrder">Placing your order&hellip;</span>
    </button>

    @unless ($checkout['ready'])
        <p class="sub">Sort out the store messages on the left to place your order.</p>
    @endunless

    <div class="secure">
        <span>&#9635; Secure checkout</span><br>
        Nothing is charged online — you pay each store on delivery or pickup.
    </div>
</div>

<div class="panel ckcard helpcard">
    <b>Need help with your order?</b>
    <p>Our support team is here to help with delivery, payment or order questions.</p>
    <a class="textlink" href="mailto:support@zooneone.com">Contact support &rarr;</a>
</div>
