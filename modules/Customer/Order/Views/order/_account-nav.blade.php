{{--
    The account sidebar from zoone_one_customer_my_orders.html.

    Trimmed to the links that exist. The design lists Wishlist, Returns,
    Favourite Stores, Bookings, Offers, Notifications and Wallet; none of those
    has a route, a table or an Action, so they are dropped rather than faked —
    the same decision the shell header made about its wishlist icons. Every
    remaining link is guarded with Route::has(), exactly as the shell nav is.
--}}
<aside class="sidebar">
    <div class="usercard">
        <div class="userpic" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</div>
        <div>
            <strong>{{ auth()->user()->name }}</strong>
            <small>Customer account</small>
        </div>
    </div>

    <div class="navlabel">Account overview</div>
    @if (Route::has('customer.account.dashboard'))
        <a class="snav" href="{{ route('customer.account.dashboard') }}"><span class="ic" aria-hidden="true">&#9638;</span>Dashboard</a>
    @endif
    @if (Route::has('customer.account'))
        <a class="snav" href="{{ route('customer.account') }}"><span class="ic" aria-hidden="true">&#9817;</span>My Profile</a>
    @endif
    @if (Route::has('customer.account.addresses'))
        <a class="snav" href="{{ route('customer.account.addresses') }}"><span class="ic" aria-hidden="true">&#8982;</span>My Addresses</a>
    @endif

    <div class="navlabel">Shopping</div>
    <a class="snav active" href="{{ route('customer.orders') }}" aria-current="page"><span class="ic" aria-hidden="true">&#9636;</span>My Orders</a>
    @if (Route::has('customer.cart'))
        <a class="snav" href="{{ route('customer.cart') }}"><span class="ic" aria-hidden="true">&#9634;</span>My Cart</a>
    @endif

    @if (Route::has('customer.account.support'))
        <a class="snav" href="{{ route('customer.account.support') }}" data-nav-support><span class="ic" aria-hidden="true">&#9993;</span>Help &amp; support</a>
    @endif

    @if (Route::has('customer.logout'))
        <div class="logout">
            <form method="POST" action="{{ route('customer.logout') }}">
                @csrf
                <button type="submit" class="snav signout"><span class="ic" aria-hidden="true">&#8618;</span>Sign out</button>
            </form>
        </div>
    @endif
</aside>
