{{--
    Checkout — zoone_one_checkout_premium.html, <main> only.

    Three sections the domain actually backs: how the order is fulfilled, where
    it goes, and what is in it. The design's "Payment method" card and its
    Discount / Taxes summary lines are not here: `orders` has no payment-method,
    discount or tax column, and payment is offline for now (decision 05-12):
    PlaceOrderAction sends the order straight to the seller. A radio nobody stores
    would be a promise this build cannot keep.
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
            <p class="sub">Confirm how and where this order should arrive, then place it.</p>
        </div>

        @if ($priced === null || $priced->isEmpty())
            <div class="panel ckcard">
                <div class="cardhead">
                    <h2>There is nothing to check out</h2>
                </div>
                <p class="sub">Your basket is empty. Add something to it and come back.</p>
                <p class="ckactions">
                    <a class="btn primary" href="{{ route('customer.home') }}">Browse stores</a>
                    <a class="btn light" href="{{ route('customer.cart') }}">Go to basket</a>
                </p>
            </div>
        @else
            @if ($blocked !== null)
                <div class="blocked" role="alert">{{ $blocked }}</div>
            @endif

            <div class="layout">
                <div>
                    @include('customer::checkout.baskets')
                    @include('customer::checkout.fulfilment')
                    @include('customer::checkout.addresses')
                    @include('customer::checkout.summary')
                </div>

                <aside class="summary">
                    @include('customer::checkout.totals')
                </aside>
            </div>
        @endif
    </div>
</main>
