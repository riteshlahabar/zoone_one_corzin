{{-- Page not found, for every surface. Stands alone on purpose: no shell, no
     Livewire, no session and no query of its own, so it still opens when the
     database is down. The name and the logo fall back to the brand in that
     case; an uploaded logo that cannot be streamed gives way to it too. --}}
@php
    $business = \App\Support\BusinessName::current();
    $logo = app(\App\Repositories\Contracts\BusinessSettingRepositoryContract::class)->current()->logoUrl();
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Page not found | {{ $business }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="stylesheet" href="{{ asset('assets/customer/tokens.css') }}">
    <style>
        * { box-sizing: border-box }
        body { margin: 0; min-height: 100vh; display: flex; flex-direction: column; background: var(--bg); color: var(--ink); font-family: var(--font-body) }
        .nf-top { background: var(--white); border-bottom: 1px solid var(--line); padding: 14px 20px; text-align: center }
        .nf-top img { height: 48px; width: auto; max-width: 100%; display: inline-block; vertical-align: middle }
        .nf-main { flex: 1; display: grid; place-items: center; padding: 32px 16px }
        .nf-card { width: 100%; max-width: 520px; background: var(--white); border: 1px solid var(--line); border-radius: var(--radius); box-shadow: var(--shadow-sm); padding: 40px 28px; text-align: center }
        .nf-code { font: 800 56px/1 var(--font-display); color: var(--purple); margin: 0 0 12px }
        h1 { font: 800 24px/1.25 var(--font-display); margin: 0 0 10px }
        p { margin: 0 0 24px; color: var(--muted); line-height: 1.6 }
        .nf-btn { display: inline-flex; align-items: center; justify-content: center; min-height: 44px; padding: 10px 24px; border-radius: var(--radius-sm); background: var(--purple); color: var(--white); font-weight: 700; text-decoration: none }
        .nf-btn:focus-visible { outline: 3px solid var(--orange); outline-offset: 2px }
    </style>
</head>

<body>
    <header class="nf-top">
        <a href="{{ url('/') }}" aria-label="{{ $business }} home">
            <img src="{{ $logo }}" alt="{{ $business }}"
                onerror="this.onerror=null;this.src='{{ asset(\App\Models\BusinessSetting::BUNDLED_LOGO) }}'"></a>
    </header>
    <main class="nf-main">
        <div class="nf-card">
            <div class="nf-code" aria-hidden="true">404</div>
            <h1>We could not find that page</h1>
            <p>The link may be old or mistyped, or the page may have been removed.</p>
            <a class="nf-btn" href="{{ url('/') }}">Go to the home page</a>
        </div>
    </main>
</body>

</html>