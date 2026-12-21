{{-- The logo from Business settings, else the ZOONE ONE wordmark, above the three guest cards: admin sign-in, seller
     sign-in and seller registration.

     One copy, because all three pointed at `assets/images/logo/login.png`,
     which the Cuba theme does not ship — a broken image on every one of them.

     The full wordmark with its tagline, unlike the panel chrome: these cards
     render it near 90px tall, where the tagline is legible. `.login-dark`
     names a #262932 ground but blends it over `images/login/login_bg.jpg`,
     which Cuba never shipped either, so the screen is light and the navy
     wordmark reads on it directly.

     Optional: $href — where the mark links. Defaults to the storefront. --}}
<div class="logo zo-brand">
    <a class="d-block" href="{{ $href ?? url('/') }}" aria-label="{{ \App\Support\BusinessName::current() }}">
        <img src="{{ \App\Support\BrandImages::logoUrl() }}" alt="{{ \App\Support\BusinessName::current() }}" decoding="async">
    </a>
    <x-brand.powered-by />
</div>
