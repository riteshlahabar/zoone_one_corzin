{{--
    Shopping cart — content taken from the <main> of
    `zoone_one_shopping_cart_premium.html` (base pass + premium editorial
    pass). Header, footer, announcement bar and that page's demo navigator are
    not here: the shell owns the chrome.

    The design's coupon box sits in each store's basket (a coupon is one
    store's offer), and its Discount line in the summary. Not shown: the
    "♡ Save" wishlist link and a hard-coded delivery ETA. The store's real
    fulfilment and fee are shown instead.
--}}
<main id="cartpage" class="wrap">
    @include('customer::cart.styles')

    <div class="breadcrumb">
        <a href="{{ route('customer.home') }}">Home</a> &nbsp;&rsaquo;&nbsp; Shopping Cart
    </div>

    <div class="pagehead">
        <div>
            <div class="eyebrow">Your picks, all in one place</div>
            <h1>
                Shopping Cart
                <span>({{ $itemCount }} {{ \Illuminate\Support\Str::plural('item', $itemCount) }})</span>
            </h1>
            <p>Review your items before moving to secure checkout.</p>
        </div>
        <a class="continue" href="{{ route('customer.stores') }}">&larr; Continue Shopping</a>
    </div>

    @if ($baskets === [] && $serviceShops === [])
        @include('customer::cart.empty')
    @else
        <div class="layout">
            <section class="cartpanel">
                @if ($baskets !== [])
                    <div class="paneltop">
                        <h2>Cart Items</h2>
                        <span>
                            Items from {{ $rollup['stores'] }}
                            {{ \Illuminate\Support\Str::plural('store', $rollup['stores']) }}
                        </span>
                    </div>
                @endif

                @foreach ($baskets as $basket)
                    @include('customer::cart.basket', [
                        'cart' => $basket['cart'],
                        'priced' => $basket['priced'],
                        'ready' => $basket['ready'],
                        'coupon' => $basket['coupon'],
                        'offers' => $basket['offers'],
                        'takesTables' => $basket['takesTables'],
                    ])
                @endforeach

                @if ($serviceShops !== [])
                    <div class="paneltop">
                        <h2>Services</h2>
                    </div>

                    @foreach ($serviceShops as $shop)
                        @include('customer::cart.services', ['shop' => $shop])
                    @endforeach
                @endif
            </section>

            <aside>
                @if ($baskets !== [])
                    @include('customer::cart.summary')
                @endif
                @include('customer::cart.benefits')
            </aside>
        </div>
    @endif

    @include('customer::shell.notify-script')
</main>
