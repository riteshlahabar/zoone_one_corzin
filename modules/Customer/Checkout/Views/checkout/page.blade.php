{{--
    Checkout — every store basket at once (decision #57). Each store is its own
    card and becomes its own order, with its own fulfilment, delivery fee,
    coupon and minimum order; one address serves every store that delivers.

    Payment is offline for now (decision 05-12): PlaceOrderAction sends each
    order straight to its store.
--}}
<main id="checkout">
    @push('styles')
        @include('customer::checkout.styles')
    @endpush

    <div class="wrap ckwrap">
        <a class="back" href="{{ route('customer.cart') }}">&larr; Back to cart</a>

        <div class="heading">
            <div class="kicker">Almost there</div>
            <h1>Complete your order</h1>
            <p class="sub">
                @if ($buyNow)
                    Buy Now: only this item is ordered. The rest of your cart stays as it is.
                @elseif (count($checkout['stores']) > 1)
                    {{ count($checkout['stores']) }} stores, one checkout. Each store gets its own order.
                @else
                    Confirm how and where this order should arrive, then place it.
                @endif
            </p>
        </div>

        @if ($blocked !== null)
            <div class="blocked" role="alert" data-field="blocked">{{ $blocked }}</div>
        @endif

        @if ($checkout['stores'] === [])
            <div class="panel ckcard">
                <div class="cardhead">
                    <h2>There is nothing to check out</h2>
                </div>
                @if ($buyNow)
                    <p class="sub">That item is no longer in your cart. It may have been ordered or removed.</p>
                @elseif ($cartHasItems)
                    <p class="sub">Nothing is ticked in your cart. Tick the products you want to buy, then check out.</p>
                @else
                    <p class="sub">Your basket is empty. Add something to it and come back.</p>
                @endif
                <p class="ckactions">
                    <a class="btn primary" href="{{ route('customer.home') }}">Browse stores</a>
                    <a class="btn light" href="{{ route('customer.cart') }}">Go to basket</a>
                </p>
            </div>
        @else
            <div class="layout">
                <div>
                    @foreach ($checkout['stores'] as $store)
                        @include('customer::checkout.summary', $store)
                    @endforeach
                    @include('customer::checkout.addresses')
                </div>

                <aside class="summary">
                    @include('customer::checkout.totals')
                </aside>
            </div>
        @endif
    </div>

    @include('customer::shell.notify-script')
    @include('customer::payment.script')
</main>
