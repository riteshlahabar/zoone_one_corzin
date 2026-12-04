{{-- Page title strip. A screen sets $pageTitle and optionally $breadcrumbs:
     [['label' => 'Catalog', 'route' => 'admin.super-category.index'], ['label' => 'Edit']] --}}
@php
    $breadcrumbs = $breadcrumbs ?? [];
@endphp
@if (! empty($pageTitle))
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>{{ $pageTitle }}</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item">
                            <a href="{{ route($panelHome ?? 'admin.dashboard') }}">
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
            </div>
        </div>
    </div>
@endif
