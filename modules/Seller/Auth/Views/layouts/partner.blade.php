{{-- Vendor login and registration shell, from the client design
     zoone_one_vendor_login_registration.html: pitch on the left, card on the
     right. Login and Register each render only the card's form. --}}
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Vendor Login & Registration' }} | {{ \App\Support\BusinessName::current() }}</title>
    <x-brand.icons />
    <link rel="stylesheet" href="{{ asset('assets/seller-auth/partner.css') }}?v={{ filemtime(public_path('assets/seller-auth/partner.css')) }}">
    @livewireStyles
</head>

<body>
    <header class="top">
        <div>
            <a class="brand" href="{{ route('customer.home') }}">
                {{-- An uploaded logo stands in for the design's letter mark and name. --}}
                @if (\App\Support\BrandImages::hasLogo())
                    <img src="{{ \App\Support\BrandImages::logoUrl() }}" alt="{{ \App\Support\BusinessName::current() }}">
                @else
                    <span class="mark">{{ mb_strtoupper(mb_substr(\App\Support\BusinessName::current(), 0, 1)) }}</span>{{ \App\Support\BusinessName::current() }}
                @endif
            </a>
            <x-brand.powered-by />
        </div>
        <div class="topright">Customer? <a href="{{ route('customer.login') }}">Customer login</a></div>
    </header>

    <main>
        <div class="shell">
            @include('seller-auth::partials.pitch')
            {{ $slot }}
        </div>
        <div class="bottom">© {{ now('Asia/Kolkata')->year }} {{ \App\Support\BusinessName::current() }} · Discover Offers. Shop Smart.</div>
    </main>

    @livewireScripts
    <script>
        // SHOW / HIDE on password fields.
        document.addEventListener('click', function (event) {
            var button = event.target.closest('[data-show]');
            if (!button) return;
            var input = document.getElementById(button.dataset.show);
            input.type = input.type === 'password' ? 'text' : 'password';
            button.textContent = input.type === 'password' ? 'SHOW' : 'HIDE';
        });

        // Scrolls to and highlights the first invalid field, per docs/rules/validation.md.
        document.addEventListener('crud-focus-invalid', function (event) {
            var name = event.detail && event.detail.field;
            var field = name && document.querySelector('[data-field="' + name + '"]');
            if (!field) return;
            field.scrollIntoView({ behavior: 'smooth', block: 'center' });
            field.classList.add('is-invalid');
            if (field.focus) field.focus({ preventScroll: true });
        });
    </script>
</body>

</html>
