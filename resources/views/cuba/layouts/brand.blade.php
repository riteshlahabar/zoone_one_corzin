{{-- The ZOONE ONE wordmark above the three guest cards: admin sign-in, seller
     sign-in and seller registration.

     One copy, because all three pointed at `assets/images/logo/login.png`,
     which the Cuba theme does not ship — a broken image on every one of them.

     The card is `.login-dark` (#262932) and the wordmark's "ZOONE" is navy, so
     the logo sits on a white plate rather than being recoloured: the brand
     palette is fixed by the client (see public/assets/customer/tokens.css).

     Optional: $href — where the mark links. Defaults to the storefront. --}}
<a class="logo zo-brand" href="{{ $href ?? url('/') }}" aria-label="ZOONE ONE">
    <img src="{{ asset('assets/customer/zoone-one-logo.webp') }}" alt="ZOONE ONE"
        width="2048" height="682" decoding="async">
</a>
