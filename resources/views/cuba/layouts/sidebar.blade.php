{{-- Data-driven sidebar. The panel's middleware shares $panelMenu, so this file
     never names a route itself and both panels reuse it unchanged.

     Each item: ['label', 'route' => ?name, 'icon' => sprite id, 'badge' => ?string,
                 'badgeColour' => ?string, 'active' => ?route pattern or list of patterns,
                 'children' => [['label', 'route'], ...]]
     A heading is ['heading' => 'Label'].

     Exactly one link is active, chosen by App\Support\ActiveMenuLink and marked
     data-zo-active (its group too). Cuba's sidebar-menu.js only compares the
     path; zooneone-sidebar.js then corrects it to the same single link. --}}
@php
    $panelMenu = app(\App\Support\ActiveMenuLink::class)->mark($panelMenu ?? [], request());
@endphp
<div class="sidebar-wrapper" data-sidebar-layout="stroke-svg">
    <div>
        {{-- No second sidebar toggle here. Cuba put a grid square beside the
             logo that duplicates the header's hamburger; one control is
             enough, and `.sidebar-toggle` in the header still drives it. --}}
        <div class="logo-wrapper">
            @include('cuba.layouts.panel-brand')
            <div class="back-btn"><i class="fa-solid fa-angle-left"></i></div>
        </div>
        <div class="logo-icon-wrapper">
            <a href="{{ route($panelHome ?? 'admin.dashboard') }}" aria-label="{{ \App\Support\BusinessName::current() }}">
                <img class="zo-panel-icon" src="{{ \App\Support\BrandImages::panelIconUrl() }}"
                    alt="{{ \App\Support\BusinessName::current() }}">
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
                            $isActive = $item['isActive'];
                        @endphp

                        <li class="sidebar-list">
                            <a class="sidebar-link sidebar-title {{ $hasChildren ? '' : 'link-nav' }} {{ $isActive ? 'active' : '' }}"
                                @if ($isActive) data-zo-active @endif
                                href="{{ $hasChildren ? 'javascript:void(0)' : route($item['route'], $item['params'] ?? []) }}">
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
                                        class="badge badge-light-{{ $item['badgeColour'] ?? 'primary' }} ms-2 position-static flex-shrink-0">{{ $item['badge'] }}</span>
                                @endif
                            </a>

                            @if ($hasChildren)
                                <ul class="sidebar-submenu">
                                    @foreach ($item['children'] as $child)
                                        @php
                                            $childActive = $child['isActive'];
                                        @endphp
                                        <li>
                                            <a href="{{ route($child['route'], $child['params'] ?? []) }}"
                                                class="{{ $childActive ? 'active' : '' }}"
                                                @if ($childActive) data-zo-active @endif>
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
