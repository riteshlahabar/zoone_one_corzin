{{--
    Storefront maintenance page (Admin → Business settings switch). Standalone
    on purpose: the shell header and footer link to screens this page is
    standing in for. Uses only the design tokens. Expects: $business
--}}
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>{{ $business->business_name }} — back shortly</title>
    <link rel="icon" href="{{ filled(app(\App\Repositories\Contracts\BusinessSettingRepositoryContract::class)->current()->favicon_path ?? null) ? route('customer.brand.favicon') : asset('favicon.ico') }}" sizes="any">
    <link rel="stylesheet" href="{{ asset('assets/customer/tokens.css') }}">
    <style>
        body{margin:0;min-height:100vh;display:grid;place-items:center;background:var(--bg, #f6f4fb);font-family:'DM Sans',system-ui,sans-serif}
        .mt-card{max-width:520px;margin:24px;background:var(--white, #fff);border:1px solid var(--line, #e6e1f0);border-radius:18px;padding:40px 34px;text-align:center;box-shadow:0 10px 30px rgba(30,20,60,.08)}
        .mt-card img{max-width:220px;max-height:60px;margin-bottom:22px}
        .mt-card h1{font-size:24px;color:var(--navy, #1d1640);margin:0 0 12px}
        .mt-card p{font-size:15px;line-height:1.7;color:var(--muted, #6b6585);margin:0 0 10px}
        .mt-card a{color:var(--purple, #5b2bd6)}
    </style>
</head>

<body>
    <main class="mt-card">
        <img src="{{ route('customer.brand.logo') }}" alt="{{ $business->business_name }}">
        <h1>We'll be back shortly</h1>
        <p>{{ $business->maintenanceText() }}</p>
        @if (filled($business->support_email))
            <p>Need help now? <a href="mailto:{{ $business->support_email }}">{{ $business->support_email }}</a></p>
        @endif
    </main>
</body>

</html>
