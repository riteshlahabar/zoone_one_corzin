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
        <strong>{{ \App\Support\DeliveryText::total(array_column($checkout['stores'], 'type'), $checkout['deliveryFee']) }}</strong>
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

    {{-- Requirements 7.1–7.2: pay online now, or cash on delivery. --}}
    <div class="paychoice" data-payment-choice>
        @if ($onlineAvailable)
            <button type="button" class="payment {{ $payOnline ? 'chosen' : '' }}" wire:click="$set('paymentMethod', 'online')" data-pay="online">
                <span class="radio"></span>
                <span><strong>Pay online{{ $simulated ? ' (test mode)' : '' }}</strong><small>UPI, cards, net banking — one payment for every store</small></span>
            </button>
        @endif
        <button type="button" class="payment {{ $payOnline ? '' : 'chosen' }}" wire:click="$set('paymentMethod', 'cod')" data-pay="cod">
            <span class="radio"></span>
            <span><strong>Cash on Delivery</strong><small>Pay each store when the order arrives or at pickup</small></span>
        </button>
    </div>

    <button type="button" class="place" wire:click="placeOrder" wire:loading.attr="disabled"
        @disabled(! $checkout['ready'])>
        <span wire:loading.remove wire:target="placeOrder, confirmPayment">
            @if ($payOnline)
                Continue to payment &middot; {{ $checkout['payable']->format() }}
            @else
                {{ count($checkout['stores']) > 1 ? 'Place '.count($checkout['stores']).' orders' : 'Place order' }}
                &middot; {{ $checkout['payable']->format() }}
            @endif
        </span>
        <span wire:loading wire:target="placeOrder">Placing your order&hellip;</span>
        <span wire:loading wire:target="confirmPayment">Confirming your payment&hellip;</span>
    </button>

    @unless ($checkout['ready'])
        <p class="sub">Sort out the store messages on the left to place your order.</p>
    @endunless

    <div class="secure">
        <span>&#9635; Secure checkout</span><br>
        @if ($payOnline)
            One payment to {{ \App\Support\BusinessName::current() }} covers every store; each store gets its own order.
        @elseif ($checkout['payable']->isZero() && ! $checkout['discount']->isZero())
            Your coupon covers everything — there is nothing to pay.
        @else
            Nothing is charged online — you pay each store on delivery or pickup.
        @endif
    </div>
</div>

<div class="panel ckcard helpcard">
    <b>Need help with your order?</b>
    <p>Our support team is here to help with delivery, payment or order questions.</p>
    <a class="textlink" href="mailto:support@zooneone.com">Contact support &rarr;</a>
</div>
