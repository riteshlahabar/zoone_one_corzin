{{--
    Order summary. Every figure is a Money the server computed this render —
    the view only formats it, and counts the ticked products only. A basket
    under its store's floor, or holding a ticked item that stopped being
    buyable, has its checkout button disabled here as well as refused inside
    PlaceOrderAction.

    One button for every basket (decision #57): checkout places one order per
    store that has ticked products, in one go. It waits until each is ready.
--}}
@php($ordered = array_filter($baskets, fn (array $basket): bool => ! $basket['priced']->isEmpty()))
<div class="summary">
    <h2>Order Summary</h2>

    <div class="line">
        <span>Items total ({{ $rollup['ticked'] }} ticked)</span>
        <b>{{ $rollup['itemsTotal']->format() }}</b>
    </div>
    <div class="line">
        <span>Delivery charges</span>
        <b>{{ $ordered === [] ? '—' : \App\Support\DeliveryText::total(array_column(array_column($ordered, 'priced'), 'deliveryType'), $rollup['deliveryFee']) }}</b>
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
        are confirmed at checkout against your address. Only ticked products are
        ordered; the rest stay in your cart.
        @if ($rollup['orders'] > 1)
            Your {{ $rollup['orders'] }} store baskets are checked out together, one order per store.
        @endif
    </div>

    @if ($rollup['canCheckout'])
        <a class="checkout" href="{{ route('customer.checkout') }}">Proceed to Checkout &nbsp;&rarr;</a>
    @elseif ($rollup['orders'] === 0)
        <button type="button" class="checkout" disabled>Proceed to Checkout</button>
        <p class="taxnote">Tick the products you want to buy.</p>
    @else
        <button type="button" class="checkout" disabled>Not ready for checkout</button>
        <p class="taxnote">Follow the message under each store above to continue.</p>
    @endif

    <div class="secure">&clubs; Secure checkout &middot; Your details are protected</div>
</div>
