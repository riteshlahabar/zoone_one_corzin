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
@php
    // Guests are asked to sign in first. A seller or admin gets no link: the
    // customer area signs their panel session out.
    $canHaveWishlist = auth()->guest() || auth()->user()->role === \App\Enums\UserRole::Customer;
@endphp
<div class="announcement">
    <div class="wrap">
        <span>Discover local businesses, everyday essentials and experiences.</span>
        {{-- Phones hide this last span (chrome.css), so the link sits inside it. --}}
        @if (Route::has('seller.register') && $business->seller_signup_enabled)
            <span><a href="{{ route('seller.register') }}">Have a business? <b>Grow with {{ \App\Support\BusinessName::current() }}</b></a></span>
        @else
            <span>Have a business? <b>Grow with {{ \App\Support\BusinessName::current() }}</b></span>
        @endif
    </div>
</div>

<header class="header">
    <div class="wrap">
        <div class="head">
            <div class="brand-logo">
                <a class="brand" href="{{ route('customer.home') }}" aria-label="{{ $business->business_name }} home">
                    <img src="{{ \App\Support\BrandImages::logoUrl() }}"
                        alt="{{ $business->business_name }}">
                </a>
                <x-brand.powered-by />
            </div>

            {{--
                Real, as of 06-12-2026. The design's own button opened a
                JavaScript prompt() and only rewrote its label; this one writes
                the pincode to the session, and every public listing filters on
                it. See app/Support/CustomerLocation.php.
            --}}
            @livewire('customer.shell.location-picker')

            {{-- A plain GET form: the term stays in the URL. Values come from SearchBoxComposer. --}}
            <form class="search" method="get" action="{{ route('customer.search') }}" role="search">
                <span aria-hidden="true">&#8981;</span>
                <label class="sr-only" for="searchInput">Search</label>
                <input id="searchInput" type="search" name="q" value="{{ $searchBox->term }}"
                    maxlength="{{ $searchBox::MAX_LENGTH }}"
                    placeholder="Search products, food, services &amp; stores...">
                <label class="sr-only" for="searchType">Search in</label>
                <select id="searchType" name="in">
                    <option value="">All</option>
                    @foreach ($searchBox::GROUPS as $key => $label)
                        <option value="{{ $key }}" @selected($searchBox->group === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                {{-- Phones show the icon, wider screens the word: the row is too narrow for both. --}}
                <button type="submit" class="btn primary" aria-label="Search">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                        stroke-linecap="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="6.5" />
                        <path d="m16 16 4.5 4.5" />
                    </svg>
                    <b>Search</b>
                </button>
            </form>

            {{--
                Icons are inline SVG, not glyphs. The design's placeholders were
                a ballot box for Orders and a chess pawn for Account, which is
                what they looked like; and the storefront loads no icon font to
                swap them for. `currentColor` keeps them on the theme.
            --}}
            <div class="head-actions">
                @customer
                    <span class="welcome">
                        Welcome <b>{{ Str::before(auth()->user()->name, ' ') }}</b>
                    </span>
                @endcustomer

                {{-- Only a customer has a cart to count; everyone else gets the plain link. --}}
                @customer
                    @livewire('customer.shell.cart-link')
                @else
                    @include('customer::shell.cart-link', ['count' => 0])
                @endcustomer

                @if ($canHaveWishlist)
                    <a class="iconbtn" href="{{ route('customer.account.wishlist') }}" aria-label="Wishlist">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 20.5 4.6 13a4.9 4.9 0 0 1 0-6.9 4.8 4.8 0 0 1 6.8 0l.6.6.6-.6a4.8 4.8 0 0 1 6.8 0 4.9 4.9 0 0 1 0 6.9z" />
                        </svg>
                        <small>Wishlist</small>
                    </a>
                @endif

                @customer
                    <a class="iconbtn" href="{{ route('customer.orders') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3.5 7.5 12 3l8.5 4.5v9L12 21l-8.5-4.5z" />
                            <path d="M3.5 7.5 12 12l8.5-4.5M12 12v9" />
                        </svg>
                        <small>Orders</small>
                    </a>
                @endcustomer

                @include('customer::layouts.partials.account-menu')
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
                    aria-haspopup="true" aria-controls="mega">Categories<svg class="caret"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m6 9 6 6 6-6" />
                    </svg></button>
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
                        @if ($canHaveWishlist)
                            <a href="{{ route('customer.account.wishlist') }}">Wishlist</a>
                        @endif
                        <a href="{{ route('customer.orders') }}">My orders</a>
                    </div>
                </div>
            </div>

            <a href="{{ route('customer.categories') }}"
                @class(['active' => request()->routeIs('customer.categories', 'customer.catalog')])>Shop</a>
            <a href="{{ route('customer.stores') }}"
                @class(['active' => request()->routeIs('customer.stores', 'customer.store')])>Stores</a>
            <a href="{{ route('customer.places') }}"
                @class(['active' => request()->routeIs('customer.places', 'customer.place', 'customer.place.listed', 'customer.pumps', 'customer.pump', 'customer.pump.listed', 'customer.traders', 'customer.trader', 'customer.trader.listed')])>Nearby</a>
            @if (Route::has('customer.services'))
                <a href="{{ route('customer.services') }}"
                    @class(['active' => request()->routeIs('customer.services*', 'customer.book*', 'customer.booking*')])>Services</a>
            @endif
            @if (Route::has('customer.offers'))
                <a href="{{ route('customer.offers') }}"
                    @class(['active' => request()->routeIs('customer.offers', 'customer.offer')])>Offers</a>
            @endif

            {{-- The design has this as a dead `href="#seller"`. It points at the
                 signup rather than the sign-in: someone clicking "Become a
                 Seller" does not have an account to sign in to yet. --}}
            {{-- /seller/register is behind `guest`: a signed-in seller gets
                 their panel instead, and other signed-in roles get no link. --}}
            @guest
                @if (Route::has('seller.register') && $business->seller_signup_enabled)
                    <a class="seller" href="{{ route('seller.register') }}">Become a Seller &#8599;</a>
                @endif
            @else
                @if (auth()->user()->isSeller() || auth()->user()->isSellerStaff())
                    <a class="seller" href="{{ route('seller.dashboard') }}">Seller Dashboard &#8599;</a>
                @endif
            @endguest
        </nav>
    </div>
</header>
