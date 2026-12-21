{{--
    The header's account slot. Three states, because /login is behind `guest`:
    a signed-in visitor sent there is bounced straight back, so it must never
    be offered a Sign in link.
      - customer  → Account button with a dropdown of the account screens
      - admin or seller → a link to their own panel
      - guest     → Sign in
--}}
@php
    $user = auth()->user();
    $accountLinks = [
        ['customer.account.dashboard', 'Dashboard'],
        ['customer.account', 'My profile'],
        ['customer.orders', 'My orders'],
        ['customer.bookings', 'My bookings'],
        ['customer.account.wishlist', 'Wishlist'],
        ['customer.account.favourite-stores', 'Favourite stores'],
        ['customer.account.addresses', 'Addresses'],
        ['customer.account.security', 'Security'],
        ['customer.account.help', 'Help & Support'],
    ];
@endphp

@customer
    <div class="acctwrap">
        <button type="button" class="iconbtn" onclick="toggleAccountMenu(event)"
            aria-haspopup="true" aria-controls="acctmenu">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="8.5" r="3.5" />
                <path d="M4.5 20a7.5 7.5 0 0 1 15 0" />
            </svg>
            <small>Account &#9662;</small>
        </button>
        <div class="acctmenu" id="acctmenu">
            <div class="accthead">{{ $user->name }}</div>
            @foreach ($accountLinks as [$routeName, $label])
                @if (Route::has($routeName))
                    <a href="{{ route($routeName) }}"
                        @class(['active' => request()->routeIs($routeName)])>{{ $label }}</a>
                @endif
            @endforeach
            <form method="POST" action="{{ route('customer.logout') }}">
                @csrf
                <button type="submit">Sign out</button>
            </form>
        </div>
    </div>
@else
    @auth
        <a class="iconbtn" href="{{ route($user->role->homeRoute()) }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3.5" y="3.5" width="7" height="7" rx="1.5" />
                <rect x="13.5" y="3.5" width="7" height="7" rx="1.5" />
                <rect x="3.5" y="13.5" width="7" height="7" rx="1.5" />
                <rect x="13.5" y="13.5" width="7" height="7" rx="1.5" />
            </svg>
            <small>My panel</small>
        </a>
    @else
        <a class="iconbtn" href="{{ route('customer.login') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="8.5" r="3.5" />
                <path d="M4.5 20a7.5 7.5 0 0 1 15 0" />
            </svg>
            <small>Sign in</small>
        </a>
    @endauth
@endcustomer
