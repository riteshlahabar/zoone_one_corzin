<!DOCTYPE html>
<html lang="en">

<head>
    @include('cuba.layouts.head')
    @include('cuba.layouts.css')
    {{-- The shared panel look: stat cards, tables, badges, buttons. Both panels, never the guest screens. --}}
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/zooneone-panel.css') }}?v={{ filemtime(public_path('assets/css/zooneone-panel.css')) }}">
    @stack('styles')
</head>

<body>
    {{-- loader starts --}}
    <div class="loader-wrapper">
        <div class="loader-index"><span></span></div>
        <svg>
            <defs></defs>
            <filter id="goo">
                <fegaussianblur in="SourceGraphic" stddeviation="11" result="blur"></fegaussianblur>
                <fecolormatrix in="blur" values="1 0 0 0 0  0 1 0 0 0  0 0 1 0 0  0 0 0 19 -9" result="goo">
                </fecolormatrix>
            </filter>
        </svg>
    </div>
    {{-- loader ends --}}

    <div class="tap-top"><i data-feather="chevrons-up"></i></div>

    <div class="page-wrapper compact-wrapper" id="pageWrapper">

        @include('cuba.layouts.header')

        <div class="page-body-wrapper">

            @include('cuba.layouts.sidebar')

            <div class="page-body">
                @include('cuba.layouts.breadcrumb')

                <div class="container-fluid">
                    @include('cuba.layouts.flash')
                </div>

                @yield('main_content')
                {{-- Livewire full-page components render here instead of a section. --}}
                {{ $slot ?? '' }}
            </div>

            @include('cuba.layouts.footer')
        </div>
    </div>

    @include('cuba.layouts.scripts')
    @stack('scripts')
</body>

</html>
