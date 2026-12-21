{{-- Page title strip: the Back button, the title and the breadcrumb.
     A screen sets $pageTitle and optionally $breadcrumbs:
     [['label' => 'Catalog', 'route' => 'admin.super-category.index'], ['label' => 'Edit']]
     One that sets no title (it heads its own card) still gets the strip, for the button.

     The one Back button of both panels: its href is the server's answer (the section's
     list, else the panel's home) and zooneone-back.js goes to the real previous page when
     that was in this panel. A panel sets $panelBackHome when its home is closed to this account. --}}
@php
    $breadcrumbs = $breadcrumbs ?? [];
    $homeUrl = route($panelHome ?? 'admin.dashboard');
    $backUrl = app(\App\Support\PanelBackLink::class)->url(
        request()->route()?->getName(),
        request()->route()?->originalParameters() ?? [],
        $panelBackHome ?? $panelHome ?? 'admin.dashboard',
        $panelMayOpen ?? null,
    );
@endphp
@if (! empty($pageTitle) || $backUrl !== null)
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6 zo-title">
                    @if ($backUrl !== null)
                        <a class="btn btn-outline-primary btn-sm zo-back" href="{{ $backUrl }}" data-zo-back="{{ parse_url($homeUrl, PHP_URL_PATH) }}">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>Back
                        </a>
                    @endif
                    @if (! empty($pageTitle))
                        <h3>{{ $pageTitle }}</h3>
                    @endif
                </div>
                @if (! empty($pageTitle))
                    <div class="col-6">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item">
                                <a href="{{ $homeUrl }}">
                                    <svg class="stroke-icon">
                                        <use href="{{ asset('assets/svg/icon-sprite.svg#stroke-home') }}"></use>
                                    </svg>
                                </a>
                            </li>
                            @foreach ($breadcrumbs as $crumb)
                                <li class="breadcrumb-item {{ $loop->last ? 'active' : '' }}">
                                    @if (! $loop->last && ! empty($crumb['route']))
                                        <a href="{{ route($crumb['route']) }}">{{ $crumb['label'] }}</a>
                                    @else
                                        {{ $crumb['label'] }}
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endif
