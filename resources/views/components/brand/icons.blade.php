{{-- The browser-tab and home-screen icons, for every page head. An uploaded
     favicon replaces all of them: a bundled icon left beside it would be the
     one many browsers pick. favicon.ico carries 16/32/48 inside it.
     The stylesheet places the credit under the logo's tagline. --}}
<link rel="stylesheet" href="{{ asset('assets/brand/powered-by.css') }}?v={{ filemtime(public_path('assets/brand/powered-by.css')) }}">
@if (\App\Support\BrandImages::hasFavicon())
    <link rel="icon" type="image/png" href="{{ \App\Support\BrandImages::faviconUrl() }}">
    <link rel="apple-touch-icon" href="{{ \App\Support\BrandImages::faviconUrl() }}">
@else
    <link rel="icon" href="{{ \App\Support\BrandImages::faviconUrl() }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/brand/zoone-one-icon-32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset(\App\Support\BrandImages::BUNDLED_ICON) }}">
@endif
