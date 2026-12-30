{{-- `customer::shell.cart-link` — the header's cart icon. $count is the number
     of different items and added services in the cart; 0 shows no number. Drawn by the CartLink
     component for a customer, and included as it is for everyone else. --}}
<a class="iconbtn" href="{{ route('customer.cart') }}"
    aria-label="{{ $count > 0 ? 'Cart, '.$count.' '.Str::plural('item', $count) : 'Cart' }}">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M4 5h2l1.6 9.3a2 2 0 0 0 2 1.7h6.9a2 2 0 0 0 2-1.6L20 8H7" />
        <circle cx="10" cy="19.5" r="1.3" />
        <circle cx="17" cy="19.5" r="1.3" />
    </svg>
    @if ($count > 0)
        <span class="cartcount">{{ $count > 99 ? '99+' : $count }}</span>
    @endif
    <small>Cart</small>
</a>
