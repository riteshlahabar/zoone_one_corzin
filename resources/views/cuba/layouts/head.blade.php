<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="{{ csrf_token() }}">
{{-- The ZOONE ONE "Z", cropped from the client wordmark. One icon set for all
     three surfaces; public/favicon.ico carries 16/32/48 inside it. --}}
<link rel="icon" href="{{ filled(app(\App\Repositories\Contracts\BusinessSettingRepositoryContract::class)->current()->favicon_path ?? null) ? route('customer.brand.favicon') : asset('favicon.ico') }}" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/brand/zoone-one-icon-32.png') }}">
<link rel="apple-touch-icon" href="{{ asset('assets/brand/zoone-one-icon-180.png') }}">
<title>{{ $title ?? ($panelTitle ?? 'Admin') }} | {{ \App\Support\BusinessName::current() }}</title>
{{-- Google font --}}
<link href="https://fonts.googleapis.com/css?family=Rubik:400,400i,500,500i,700,700i&amp;display=swap"
    rel="stylesheet">
<link href="https://fonts.googleapis.com/css?family=Roboto:300,300i,400,400i,500,500i,700,700i,900&amp;display=swap"
    rel="stylesheet">
