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
                <div class="brand-logo footer-brand-logo">
                    <a class="brand" href="{{ route('customer.home') }}"
                        aria-label="{{ $business->business_name }} home">
                        <img src="{{ \App\Support\BrandImages::footerLogoUrl() }}"
                            alt="{{ $business->business_name }}">
                    </a>
                    <x-brand.powered-by />
                </div>
                <p style="max-width:290px">Discover local stores, shop products, book services and explore
                    useful places — all in one place.</p>
                @if (Route::has('seller.register') && $business->seller_signup_enabled)
                    <a class="footer-business" href="{{ route('seller.register') }}">Have a business? <b>Grow with {{ \App\Support\BusinessName::current() }} &rarr;</b></a>
                @endif

                {{-- Admin → Business settings. Each line shows only when set. --}}
                <div class="footer-contact">
                    @if (filled($business->address))
                        <p>{{ $business->address }}</p>
                    @endif
                    @if (filled($business->support_email))
                        <a href="mailto:{{ $business->support_email }}">{{ $business->support_email }}</a>
                    @endif
                    @if (filled($business->support_phone))
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $business->support_phone) }}">{{ $business->support_phone }}</a>
                    @endif
                </div>
                @if ($business->socialLinks() !== [])
                    <div class="footer-social">
                        @foreach ($business->socialLinks() as $label => $url)
                            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer">{{ $label }}</a>
                        @endforeach
                    </div>
                @endif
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
                @if (Route::has('seller.register') && $business->seller_signup_enabled)
                    <a href="{{ route('seller.register') }}">Become a Seller</a>
                @endif
                @if (Route::has('seller.login'))
                    <a href="{{ route('seller.login') }}">Seller Login</a>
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

            @if ($footerPages !== [])
                <div>
                    <h4>Help &amp; Policies</h4>
                    @foreach ($footerPages as $slug => $title)
                        <a href="{{ route('customer.page', ['slug' => $slug]) }}">{{ $title }}</a>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="footerbottom">
            <span>&copy; {{ \App\Support\IstDate::now()->format('Y') }} {{ $business->business_name }}. All rights reserved.</span>
            <span>Discover Offers. Shop Smart.</span>
        </div>
    </div>
</footer>
