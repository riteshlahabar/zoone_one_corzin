{{--
    Order summary. Every figure is a Money the server computed this render —
    the view only formats it. A basket under its store's floor, or holding an
    item that stopped being buyable, has its checkout button disabled here as
    well as refused inside PlaceOrderAction.

    One button for every basket (decision #57): checkout places one order per
    store in one go. It waits until every store's basket is ready.
--}}
<div class="summary">
    <h2>Order Summary</h2>

    <div class="line">
        <span>Items total</span>
        <b>{{ $rollup['itemsTotal']->format() }}</b>
    </div>
    <div class="line">
        <span>Delivery charges</span>
        <b>{{ \App\Support\DeliveryText::total(array_column(array_column($baskets, 'priced'), 'deliveryType'), $rollup['deliveryFee']) }}</b>
    </div>
    @unless ($rollup['discount']->isZero())
        <div class="line discount">
            <span>Coupon discount</span>
            <b>&minus; {{ $rollup['discount']->format() }}</b>
        </div>
    @endunless

    <div class="divider"></div>

    <div class="total">
        <span>Total Amount</span>
        <strong>{{ $rollup['grandTotal']->format() }}</strong>
    </div>

    <div class="taxnote">
        Inclusive of applicable taxes. Delivery charges are each store's own and
        are confirmed at checkout against your address.
        @if ($rollup['stores'] > 1)
            Your {{ $rollup['stores'] }} store baskets are checked out together, one order per store.
        @endif
    </div>

    @if (collect($baskets)->every(fn (array $basket): bool => $basket['ready']))
        <a class="checkout" href="{{ route('customer.checkout') }}">Proceed to Checkout &nbsp;&rarr;</a>
    @else
        <button type="button" class="checkout" disabled>Not ready for checkout</button>
        <p class="taxnote">Follow the message under each store above to continue.</p>
    @endif

    <div class="secure">&clubs; Secure checkout &middot; Your details are protected</div>
</div>
