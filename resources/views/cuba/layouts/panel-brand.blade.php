{{-- The logo from Business settings, else the ZOONE ONE mark, in the panel chrome: the sidebar head and the header's
     mobile logo. Replaces Cuba's demo logo.png / logo_dark.png.

     The bundled mark is the COMPACT lockup, not the full wordmark the storefront and the guest
     screens use. Cuba's own logo is 121x35 and the sidebar head's padding is
     built around a ~35px mark; at that height the wordmark's tagline renders
     about four pixels tall and reads as a grey smudge. assets/brand builds the
     lockup from the same client file with the tagline dropped.

     One file rather than a for-light/for-dark pair — navy and orange on white
     reads on both panel themes. --}}
<div class="zo-panel-brand">
    <a class="d-block" href="{{ route($panelHome ?? 'admin.dashboard') }}" aria-label="{{ \App\Support\BusinessName::current() }}">
        <img src="{{ \App\Support\BrandImages::logoUrl(\App\Support\BrandImages::BUNDLED_PANEL_LOGO) }}"
            alt="{{ \App\Support\BusinessName::current() }}" decoding="async">
    </a>
    <x-brand.powered-by />
</div>
