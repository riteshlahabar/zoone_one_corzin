{{--
    THE canonical storefront footer.

    Structure taken verbatim from
    `Zoone One final Design Front view/zoone_one_homepage_logo_slider.html`,
    line 226 — the one and only source of storefront chrome. No other design
    page's footer is used anywhere.

    Links whose route is not registered yet are dropped rather than stubbed.
--}}
<footer class="footer">
    <div class="wrap">
        <div class="footergrid">
            <div>
                <a class="brand brand-logo footer-brand-logo" href="{{ route('customer.home') }}"
                    aria-label="ZOONE ONE home">
                    <img src="{{ asset('assets/customer/zoone-one-logo.webp') }}"
                        alt="ZOONE ONE — Discover Offers. Shop Smart.">
                </a>
                <p style="max-width:290px">Discover local stores, shop products, book services and explore
                    useful places — all in one place.</p>
            </div>

            <div>
                <h4>Explore</h4>
                <a href="{{ route('customer.categories') }}">All Categories</a>
                <a href="{{ route('customer.stores') }}">Local Stores</a>
                <a href="{{ route('customer.places') }}">Nearby Places</a>
                @if (Route::has('customer.services'))
                    <a href="{{ route('customer.services') }}">Local Services</a>
                @endif
            </div>

            <div>
                <h4>For Business</h4>
                {{-- Two links, two destinations: the design listed both and
                     they were both pointed at the sign-in while no signup
                     existed. "Become a Seller" is the signup now. --}}
                @if (Route::has('seller.register'))
                    <a href="{{ route('seller.register') }}">Become a Seller</a>
                @endif
                @if (Route::has('seller.login'))
                    <a href="{{ route('seller.login') }}">Vendor Login</a>
                @endif
            </div>

            <div>
                <h4>Your Account</h4>
                @customer
                    <a href="{{ route('customer.account.dashboard') }}">Dashboard</a>
                    <a href="{{ route('customer.orders') }}">My Orders</a>
                    @if (Route::has('customer.bookings'))
                        <a href="{{ route('customer.bookings') }}">My Bookings</a>
                    @endif
                    <a href="{{ route('customer.account.addresses') }}">My Addresses</a>
                @else
                    @guest
                        <a href="{{ route('customer.login') }}">Sign in or register</a>
                    @endguest
                @endcustomer
                <a href="{{ route('customer.cart') }}">Shopping Cart</a>
            </div>
        </div>

        <div class="footerbottom">
            <span>&copy; {{ \App\Support\IstDate::now()->format('Y') }} ZOONE ONE. All rights reserved.</span>
            <span>Discover Offers. Shop Smart.</span>
        </div>
    </div>
</footer>
