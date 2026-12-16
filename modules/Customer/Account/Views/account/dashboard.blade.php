@php
    use App\Support\IstDate;
@endphp

{{--
    Account → Dashboard. Content only, from the <main> of
    `zoone_one_customer_dashboard.html`.

    The design's service-booking, offers and favourites tiles and panels are
    absent: none of them has a table, an Action or a requirement behind it, and
    a tile is not a reason to invent one. The four tiles below are the four
    things the marketplace actually knows about a customer.
--}}
<main id="account-dashboard" class="accountpage">
    <div class="wrap">
        <div class="breadcrumb">
            <a href="{{ route('customer.home') }}">Home</a> &nbsp;/&nbsp; <b>My Account</b>
        </div>

        <div class="accountlayout">
            @include('customer::account.sidebar', ['customer' => $customer])

            <div class="accountbody">
                <div class="pagehead">
                    <div>
                        <h1>Hello, {{ $customer->name }}</h1>
                        <p>Here is where your {{ \App\Support\BusinessName::current() }} account stands today.</p>
                    </div>
                    <div class="datechip">{{ $today }} IST</div>
                </div>

                <div class="accounthero">
                    <div>
                        <div class="kicker">YOUR LOCAL DISCOVERY HUB</div>
                        <h2>Good things are closer than you think.</h2>
                        <p>Explore nearby stores, shop fresh offers and keep every order in one place.</p>
                    </div>
                    @if (Route::has('customer.stores'))
                        <a class="btn primary" href="{{ route('customer.stores') }}">
                            Explore nearby stores &rarr;
                        </a>
                    @endif
                </div>

                <div class="stats">
                    <div class="stat">
                        <div class="stat-icon" aria-hidden="true">&#9636;</div>
                        <div>
                            <strong>{{ $orderCount }}</strong>
                            <small>Orders placed</small>
                        </div>
                    </div>
                    <div class="stat">
                        <div class="stat-icon" aria-hidden="true">&#9863;</div>
                        <div>
                            <strong>{{ $basketCount }}</strong>
                            <small>Baskets open</small>
                        </div>
                    </div>
                    <div class="stat">
                        <div class="stat-icon" aria-hidden="true">&#9635;</div>
                        <div>
                            <strong>{{ $cartUnits }}</strong>
                            <small>Items waiting in them</small>
                        </div>
                    </div>
                    <div class="stat">
                        <div class="stat-icon" aria-hidden="true">&#8982;</div>
                        <div>
                            <strong>{{ $addressCount }}</strong>
                            <small>Saved addresses</small>
                        </div>
                    </div>
                </div>

                <div class="columns">
                    <div class="panelstack">
                        <div class="panel">
                            <div class="panelhead">
                                <h3>Recent orders</h3>
                                @if (Route::has('customer.orders'))
                                    <a class="textlink" href="{{ route('customer.orders') }}">
                                        View all orders &rarr;
                                    </a>
                                @endif
                            </div>

                            @forelse ($recentOrders as $order)
                                @php
                                    $tone = $order->status->isPayoutEligible()
                                        ? 'ok'
                                        : ($order->status->isSettled() ? 'off' : 'wait');
                                @endphp
                                <div class="order" wire:key="order-{{ $order->id }}">
                                    <div class="ordericon" aria-hidden="true">&#9636;</div>
                                    <div>
                                        <strong>{{ $order->seller?->store_name ?? \App\Support\BusinessName::current().' store' }}</strong>
                                        <small>
                                            {{ $order->order_number }} &middot;
                                            {{ $order->lines_count }}
                                            {{ (int) $order->lines_count === 1 ? 'item' : 'items' }}<br>
                                            {{ IstDate::dateTime($order->placed_at ?? $order->created_at) }}
                                        </small>
                                    </div>
                                    <div class="order-right">
                                        <span class="price">{{ $order->grandTotal()->format() }}</span>
                                        <span class="pill tone-{{ $tone }}">{{ $order->status->label() }}</span>
                                        @if (Route::has('customer.order'))
                                            <a class="textlink"
                                                href="{{ route('customer.order', $order->id) }}">Details
                                                &rarr;</a>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <p class="emptyhint">No orders yet. Once you place one it shows up here with
                                    its live status.</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="panelstack">
                        <div class="panel">
                            <div class="panelhead">
                                <h3>Quick access</h3>
                            </div>
                            <div class="quick">
                                @if (Route::has('customer.orders'))
                                    <a href="{{ route('customer.orders') }}"><i aria-hidden="true">&#9636;</i>
                                        My orders</a>
                                @endif
                                @if (Route::has('customer.cart'))
                                    <a href="{{ route('customer.cart') }}"><i aria-hidden="true">&#9863;</i>
                                        My cart</a>
                                @endif
                                <a href="{{ route('customer.account') }}"><i aria-hidden="true">&#9817;</i>
                                    Edit profile</a>
                                @if (Route::has('customer.account.addresses'))
                                    <a href="{{ route('customer.account.addresses') }}"><i
                                            aria-hidden="true">&#8982;</i> Addresses</a>
                                @endif
                                @if (Route::has('customer.categories'))
                                    <a href="{{ route('customer.categories') }}"><i
                                            aria-hidden="true">&#9638;</i> Categories</a>
                                @endif
                                @if (Route::has('customer.stores'))
                                    <a href="{{ route('customer.stores') }}"><i aria-hidden="true">&#9635;</i>
                                        Stores</a>
                                @endif
                            </div>
                        </div>

                        <div class="panel">
                            <div class="panelhead">
                                <h3>Account assistance</h3>
                            </div>
                            <p class="emptyhint">Need help with an order or a payment? Open the order and use
                                its tracking page for the latest update from the store.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

@include('customer::account.dashboard-styles')
