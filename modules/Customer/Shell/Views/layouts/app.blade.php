{{--
    THE storefront shell — `customer::layouts.app`.

    Every customer-facing screen renders inside this one layout. Header and
    footer come only from `zoone_one_homepage_logo_slider.html`; a page agent
    supplies the <main> content and nothing else.

    What a page contributes:
      $slot                     — the page's own <main> element
      @push('styles')  …        — that page's vanilla CSS, consuming var(--…)
      @push('scripts') …        — that page's own behaviour
      #[Title('…')] or $title   — the browser title; the business name is added here

    What a page must never do: re-declare a design token, restate a chrome
    rule, or print its own header or footer.
--}}
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <x-brand.icons />

    <title>{{ isset($title) ? $title.' | '.\App\Support\BusinessName::current() : \App\Support\BusinessName::current().' — Discover Offers. Shop Smart.' }}</title>

    {{-- The two display faces the design uses, nothing more. --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap">

    {{-- Tokens first, chrome second. Nothing else is global.
         ?v= is the file's mtime: the host caches assets for 7 days, so a
         deploy must change the URL or browsers keep the old CSS/JS. --}}
    @php($versioned = fn (string $path) => asset($path).'?v='.(@filemtime(public_path($path)) ?: '0'))
    <link rel="stylesheet" href="{{ $versioned('assets/customer/tokens.css') }}">
    <link rel="stylesheet" href="{{ $versioned('assets/customer/chrome.css') }}">
    <link rel="stylesheet" href="{{ $versioned('assets/css/zooneone-viewer.css') }}">
    <link rel="stylesheet" href="{{ $versioned('assets/css/zooneone-card-heart.css') }}">

    @stack('styles')

    @livewireStyles
</head>

<body>
    @include('customer::layouts.partials.header')

    @livewire('customer.shell.coverage-notice')

    {{ $slot }}

    @include('customer::layouts.partials.footer')

    @include('customer::engagement.review-popup-mount')

    {{-- The shell owns the toast element; any page calls notify('…'). --}}
    <div class="toast" id="toast" role="status" aria-live="polite"></div>

    <script src="{{ $versioned('assets/customer/chrome.js') }}"></script>
    {{-- What became of the purchase a sign-in just finished. --}}
    @if ($signInNotice = session(\Modules\Customer\Shell\SignIn\ContinueAfterSignIn::NOTICE))
        <script>window.notify({{ \Illuminate\Support\Js::from($signInNotice['message']) }});</script>
    @endif
    {{-- Makes a large photo smaller before it is sent (customer returns). --}}
    <script src="{{ $versioned('assets/js/zooneone-picture-shrink.js') }}"></script>
    {{-- Pictures open in one popup on the page (links with data-viewer). --}}
    <x-viewer.scripts />
    {{-- The wishlist heart on every product card (customer::engagement.card-heart). --}}
    <script src="{{ $versioned('assets/js/zooneone-card-heart.js') }}"></script>

    @livewireScripts

    @stack('scripts')
</body>

</html>
