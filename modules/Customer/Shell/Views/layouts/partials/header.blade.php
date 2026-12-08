{{--
    THE canonical storefront header.

    Markup is taken verbatim (structurally) from
    `Zoone One final Design Front view/zoone_one_homepage_logo_slider.html`,
    lines 169-176 — the one and only source of storefront chrome. No other
    design page's header is used anywhere.

    The base64 logo that was inlined twice in that file now lives at
    public/assets/customer/zoone-one-logo.webp.

    Menu items whose route is not registered yet are dropped rather than
    stubbed, exactly as the seller sidebar does.
--}}
<div class="announcement">
    <div class="wrap">
        <span>Discover local businesses, everyday essentials and experiences.</span>
        <span>Have a business? <b>Grow with ZOONE ONE &rarr;</b></span>
    </div>
</div>

<header class="header">
    <div class="wrap">
        <div class="head">
            <a class="brand brand-logo" href="{{ route('customer.home') }}" aria-label="ZOONE ONE home">
                <img src="{{ asset('assets/customer/zoone-one-logo.webp') }}"
                    alt="ZOONE ONE — Discover Offers. Shop Smart.">
            </a>

            {{--
                Real, as of 06-12-2026. The design's own button opened a
                JavaScript prompt() and only rewrote its label; this one writes
                the pincode to the session, and every public listing filters on
                it. See app/Support/CustomerLocation.php.
            --}}
            @livewire('customer.shell.location-picker')

            {{-- Design placeholder: there is no search screen in this phase. --}}
            <div class="search">
                <span aria-hidden="true">&#8981;</span>
                <label class="sr-only" for="searchInput">Search</label>
                <input id="searchInput" type="search"
                    placeholder="Search products, services, stores &amp; places...">
                <label class="sr-only" for="searchType">Search in</label>
                <select id="searchType">
                    <option>All</option>
                    <option>Products</option>
                    <option>Stores</option>
                </select>
                <button type="button" class="btn primary" style="padding:9px 13px"
                    onclick="notify('Search is not connected yet.')">Search</button>
            </div>

            <div class="head-actions">
                <a class="iconbtn" href="{{ route('customer.cart') }}">&#9863;<small>Cart</small></a>
                @auth
                    <a class="iconbtn" href="{{ route('customer.orders') }}">&#9744;<small>Orders</small></a>
                    <a class="iconbtn" href="{{ route('customer.account') }}">&#9817;<small>Account</small></a>
                @else
                    <a class="iconbtn" href="{{ route('customer.login') }}">&#9817;<small>Sign in</small></a>
                @endauth
            </div>

            <button type="button" class="mobilemenu" onclick="toggleMobileNav()"
                aria-label="Open menu">&#9776;</button>
        </div>
    </div>

    <div class="navline" id="navline">
        <nav class="nav wrap">
            <a href="{{ route('customer.home') }}"
                @class(['active' => request()->routeIs('customer.home')])>Home</a>

            <div class="mega-wrap">
                <button type="button" class="navtrigger" onclick="toggleMega(event)"
                    aria-haspopup="true" aria-controls="mega">Categories&#8964;</button>
                <div class="mega" id="mega">
                    <div>
                        <h4>SHOP PRODUCTS</h4>
                        <a href="{{ route('customer.categories') }}">All categories</a>
                    </div>
                    <div>
                        <h4>LOCAL STORES</h4>
                        <a href="{{ route('customer.stores') }}">Browse stores</a>
                        <a href="{{ route('customer.places') }}">Nearby places</a>
                    </div>
                    @if (Route::has('customer.services'))
                        <div>
                            <h4>LOCAL SERVICES</h4>
                            <a href="{{ route('customer.services') }}">Book a service</a>
                            @if (Route::has('customer.bookings'))
                                <a href="{{ route('customer.bookings') }}">My bookings</a>
                            @endif
                        </div>
                    @endif
                    <div>
                        <h4>YOUR ACCOUNT</h4>
                        <a href="{{ route('customer.cart') }}">Shopping cart</a>
                        <a href="{{ route('customer.orders') }}">My orders</a>
                    </div>
                </div>
            </div>

            <a href="{{ route('customer.categories') }}"
                @class(['active' => request()->routeIs('customer.categories', 'customer.catalog')])>Shop</a>
            <a href="{{ route('customer.stores') }}"
                @class(['active' => request()->routeIs('customer.stores', 'customer.store')])>Stores</a>
            <a href="{{ route('customer.places') }}"
                @class(['active' => request()->routeIs('customer.places', 'customer.place')])>Nearby</a>
            @if (Route::has('customer.services'))
                <a href="{{ route('customer.services') }}"
                    @class(['active' => request()->routeIs('customer.services*', 'customer.book*', 'customer.booking*')])>Services</a>
            @endif

            {{-- The design has this as a dead `href="#seller"`. It points at the
                 signup rather than the sign-in: someone clicking "Become a
                 Seller" does not have an account to sign in to yet. --}}
            @if (Route::has('seller.register'))
                <a class="seller" href="{{ route('seller.register') }}">Become a Seller &#8599;</a>
            @endif
        </nav>
    </div>
</header>
