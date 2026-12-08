{{-- The ZOONE ONE wordmark in the panel chrome: the sidebar head and the
     header's mobile logo. Replaces Cuba's demo logo.png / logo_dark.png.

     One file rather than a for-light/for-dark pair — the wordmark is navy and
     orange on white and reads on both panel themes. --}}
<a class="zo-panel-brand" href="{{ route($panelHome ?? 'admin.dashboard') }}" aria-label="ZOONE ONE">
    <img src="{{ asset('assets/customer/zoone-one-logo.webp') }}" alt="ZOONE ONE"
        width="2048" height="682" decoding="async">
</a>
