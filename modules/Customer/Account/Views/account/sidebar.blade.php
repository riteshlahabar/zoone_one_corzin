{{--
    The account rail, shared by the dashboard, the profile and the address book
    (design: `zoone_one_customer_dashboard.html` <main>, the <aside class="sidebar">).

    Links whose route is not registered are dropped rather than stubbed, the
    same way the shell header and footer do it — so the design's Wishlist,
    Bookings, Wallet and Help entries are simply not here: nothing backs them.

    The grid that holds this rail beside the page body lives here too, because
    three screens share it and one copy is better than three.

    Expects: $customer
--}}
@php
    $initials = collect(explode(' ', trim((string) $customer->name)))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<aside class="sidebar">
    <div class="usercard">
        <div class="userpic" aria-hidden="true">{{ $initials !== '' ? $initials : '?' }}</div>
        <div>
            <strong>{{ $customer->name }}</strong>
            <small>Customer account</small>
        </div>
    </div>

    <div class="navlabel">ACCOUNT OVERVIEW</div>
    @if (Route::has('customer.account.dashboard'))
        <a class="snav @if (request()->routeIs('customer.account.dashboard')) active @endif"
            href="{{ route('customer.account.dashboard') }}">
            <span class="ic" aria-hidden="true">&#9638;</span>Dashboard
        </a>
    @endif
    <a class="snav @if (request()->routeIs('customer.account')) active @endif"
        href="{{ route('customer.account') }}">
        <span class="ic" aria-hidden="true">&#9817;</span>My Profile
    </a>
    @if (Route::has('customer.account.addresses'))
        <a class="snav @if (request()->routeIs('customer.account.addresses')) active @endif"
            href="{{ route('customer.account.addresses') }}">
            <span class="ic" aria-hidden="true">&#8982;</span>My Addresses
        </a>
    @endif

    <div class="navlabel">SHOPPING</div>
    @if (Route::has('customer.orders'))
        <a class="snav @if (request()->routeIs('customer.orders')) active @endif"
            href="{{ route('customer.orders') }}">
            <span class="ic" aria-hidden="true">&#9636;</span>My Orders
        </a>
    @endif
    @if (Route::has('customer.cart'))
        <a class="snav" href="{{ route('customer.cart') }}">
            <span class="ic" aria-hidden="true">&#9863;</span>Shopping Cart
        </a>
    @endif
    @if (Route::has('customer.stores'))
        <a class="snav" href="{{ route('customer.stores') }}">
            <span class="ic" aria-hidden="true">&#9635;</span>Browse Stores
        </a>
    @endif

    <div class="logout">
        <form method="POST" action="{{ route('customer.logout') }}">
            @csrf
            <button type="submit" class="snav snavbtn">
                <span class="ic" aria-hidden="true">&#8618;</span>Sign out
            </button>
        </form>
    </div>
</aside>

@include('customer::account.account-shell-styles')
