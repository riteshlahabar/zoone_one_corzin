{{-- The ZOONE ONE mark in the panel chrome: the sidebar head and the header's
     mobile logo. Replaces Cuba's demo logo.png / logo_dark.png.

     The COMPACT lockup, not the full wordmark the storefront and the guest
     screens use. Cuba's own logo is 121x35 and the sidebar head's padding is
     built around a ~35px mark; at that height the wordmark's tagline renders
     about four pixels tall and reads as a grey smudge. assets/brand builds the
     lockup from the same client file with the tagline dropped.

     One file rather than a for-light/for-dark pair — navy and orange on white
     reads on both panel themes. --}}
<a class="zo-panel-brand" href="{{ route($panelHome ?? 'admin.dashboard') }}" aria-label="ZOONE ONE">
    <img src="{{ asset('assets/brand/zoone-one-lockup.webp') }}" alt="ZOONE ONE"
        width="1231" height="300" decoding="async">
</a>
