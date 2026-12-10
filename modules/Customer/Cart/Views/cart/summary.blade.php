{{--
    Order summary. Every figure is a Money the server computed this render —
    the view only formats it. A basket under its store's floor, or holding an
    item that stopped being buyable, has its checkout button disabled here as
    well as refused inside PlaceOrderAction.

    One button per basket, because one cart is one store and therefore one
    order. The design drew a single button; the domain has never allowed a
    single order across two stores.
--}}
<div class="summary">
    <h2>Order Summary</h2>

    <div class="line">
        <span>Items total</span>
        <b>{{ $rollup['itemsTotal']->format() }}</b>
    </div>
    <div class="line">
        <span>Delivery charges</span>
        <b>{{ $rollup['deliveryFee']->isZero() ? 'FREE' : $rollup['deliveryFee']->format() }}</b>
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
            Your {{ $rollup['stores'] }} baskets are checked out one store at a time.
        @endif
    </div>

    @foreach ($baskets as $basket)
        @if ($basket['ready'])
            <a class="checkout" href="{{ route('customer.checkout', ['cart' => $basket['cart']->id]) }}">
                @if ($rollup['stores'] > 1)
                    Checkout {{ $basket['priced']->seller->store_name }}
                @else
                    Proceed to Checkout
                @endif
                &nbsp;&rarr;
            </a>
        @else
            <button type="button" class="checkout" disabled>
                @if ($rollup['stores'] > 1)
                    {{ $basket['priced']->seller->store_name }} not ready
                @else
                    Not ready for checkout
                @endif
            </button>
        @endif
    @endforeach

    <div class="secure">&clubs; Secure checkout &middot; Your details are protected</div>
</div>
