{{-- Data-driven sidebar. The panel's middleware shares $panelMenu, so this file
     never names a route itself and both panels reuse it unchanged.

     Each item: ['label', 'route' => ?name, 'icon' => sprite id, 'badge' => ?string,
                 'badgeColour' => ?string, 'active' => ?route pattern,
                 'children' => [['label', 'route'], ...]]
     A heading is ['heading' => 'Label']. --}}
@php
    $panelMenu = $panelMenu ?? [];
@endphp
<div class="sidebar-wrapper" data-sidebar-layout="stroke-svg">
    <div>
        <div class="logo-wrapper">
            <a href="{{ route($panelHome ?? 'admin.dashboard') }}">
                <img class="img-fluid for-light" src="{{ asset('assets/images/logo/logo.png') }}"
                    alt="{{ config('app.name') }}">
                <img class="img-fluid for-dark" src="{{ asset('assets/images/logo/logo_dark.png') }}"
                    alt="{{ config('app.name') }}">
            </a>
            <div class="back-btn"><i class="fa-solid fa-angle-left"></i></div>
            <div class="toggle-sidebar">
                <i class="status_toggle middle sidebar-toggle" data-feather="grid"></i>
            </div>
        </div>
        <div class="logo-icon-wrapper">
            <a href="{{ route($panelHome ?? 'admin.dashboard') }}">
                <img class="img-fluid" src="{{ asset('assets/images/logo/logo-icon.png') }}"
                    alt="{{ config('app.name') }}">
            </a>
        </div>

        <nav class="sidebar-main">
            <div class="left-arrow" id="left-arrow"><i data-feather="arrow-left"></i></div>

            <div id="sidebar-menu">
                <ul class="sidebar-links" id="simple-bar">
                    <li class="back-btn">
                        <div class="mobile-back text-end">
                            <span>Back</span><i class="fa-solid fa-angle-right ps-2" aria-hidden="true"></i>
                        </div>
                    </li>

                    @foreach ($panelMenu as $item)
                        @if (isset($item['heading']))
                            <li class="sidebar-main-title">
                                <div>
                                    <h6>{{ $item['heading'] }}</h6>
                                </div>
                            </li>
                        @continue
                        @endif

                        @php
                            $hasChildren = ! empty($item['children']);
                            $isActive = isset($item['active']) && request()->routeIs($item['active']);
                        @endphp

                        <li class="sidebar-list">
                            <a class="sidebar-link sidebar-title {{ $hasChildren ? '' : 'link-nav' }} {{ $isActive ? 'active' : '' }}"
                                href="{{ $hasChildren ? 'javascript:void(0)' : route($item['route']) }}">
                                <svg class="stroke-icon">
                                    <use href="{{ asset('assets/svg/icon-sprite.svg#stroke-' . $item['icon']) }}">
                                    </use>
                                </svg>
                                <svg class="fill-icon">
                                    <use href="{{ asset('assets/svg/icon-sprite.svg#fill-' . $item['icon']) }}"></use>
                                </svg>
                                <span>{{ $item['label'] }}</span>
                                @if (! empty($item['badge']))
                                    <span
                                        class="badge badge-light-{{ $item['badgeColour'] ?? 'primary' }} ms-2">{{ $item['badge'] }}</span>
                                @endif
                            </a>

                            @if ($hasChildren)
                                <ul class="sidebar-submenu {{ $isActive ? 'd-block' : '' }}">
                                    @foreach ($item['children'] as $child)
                                        <li>
                                            <a href="{{ route($child['route']) }}"
                                                class="{{ isset($child['active']) && request()->routeIs($child['active']) ? 'active' : '' }}">
                                                {{ $child['label'] }}
                                                @if (! empty($child['badge']))
                                                    <span
                                                        class="badge badge-light-{{ $child['badgeColour'] ?? 'primary' }} ms-1">{{ $child['badge'] }}</span>
                                                @endif
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="right-arrow" id="right-arrow"><i data-feather="arrow-right"></i></div>
        </nav>
    </div>
</div>
