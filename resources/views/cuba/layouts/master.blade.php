<!DOCTYPE html>
<html lang="en">

<head>
    @include('cuba.layouts.head')
    @include('cuba.layouts.css')
    {{-- The shared panel look: stat cards, tables, badges, buttons. Both panels, never the guest screens. --}}
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/zooneone-panel.css') }}?v={{ filemtime(public_path('assets/css/zooneone-panel.css')) }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/zooneone-documents.css') }}?v={{ filemtime(public_path('assets/css/zooneone-documents.css')) }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/zooneone-search-select.css') }}?v={{ filemtime(public_path('assets/css/zooneone-search-select.css')) }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/zooneone-rich-text.css') }}?v={{ filemtime(public_path('assets/css/zooneone-rich-text.css')) }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/zooneone-viewer.css') }}?v={{ filemtime(public_path('assets/css/zooneone-viewer.css')) }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/zooneone-back.css') }}?v={{ filemtime(public_path('assets/css/zooneone-back.css')) }}">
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
                    {{-- A standing notice a panel shares with its screens (seller: KYC being checked again). --}}
                    @if ($panelNotice ?? null)
                        <div class="alert alert-light-warning d-flex flex-wrap align-items-center gap-3" role="status" data-panel-notice>
                            <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                            <span class="flex-grow-1" style="flex-basis:260px">{{ $panelNotice['message'] }}</span>
                            @isset($panelNotice['url'])
                                <a class="btn btn-warning btn-sm" href="{{ $panelNotice['url'] }}">{{ $panelNotice['label'] }}</a>
                            @endisset
                        </div>
                    @endif
                </div>

                @yield('main_content')
                {{-- Livewire full-page components render here instead of a section. --}}
                {{ $slot ?? '' }}
            </div>

            @include('cuba.layouts.footer')
        </div>
    </div>

    @include('cuba.layouts.scripts')
    {{-- The Back button in the title strip (cuba.layouts.breadcrumb) --}}
    <script src="{{ asset('assets/js/zooneone-back.js') }}?v={{ filemtime(public_path('assets/js/zooneone-back.js')) }}"></script>
    {{-- Dropdowns and lists with a search box (x-panel.search-select, x-panel.filter-list), and the formatting text box (x-panel.rich-text) --}}
    @foreach (['zooneone-search-text', 'zooneone-search-select', 'zooneone-filter-list', 'zooneone-rich-text-clean', 'zooneone-rich-text'] as $script)
        <script src="{{ asset("assets/js/{$script}.js") }}?v={{ filemtime(public_path("assets/js/{$script}.js")) }}"></script>
    @endforeach
    {{-- Pictures and PDFs open in one popup on the page (links with data-viewer). --}}
    <x-viewer.scripts />
    @stack('scripts')
</body>

</html>
