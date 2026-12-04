{{-- Page header. Cuba's demo cart, bookmark and promo widgets are removed; what
     is left is the logo, the sidebar toggle and the signed-in account. --}}
<div class="page-header">
    <div class="header-wrapper row m-0">
        <div class="header-logo-wrapper col-auto p-0">
            <div class="logo-wrapper">
                <a href="{{ route($panelHome ?? 'admin.dashboard') }}">
                    <img class="img-fluid for-light" src="{{ asset('assets/images/logo/logo.png') }}"
                        alt="{{ config('app.name') }}">
                    <img class="img-fluid for-dark" src="{{ asset('assets/images/logo/logo_dark.png') }}"
                        alt="{{ config('app.name') }}">
                </a>
            </div>
            <div class="toggle-sidebar">
                <i class="status_toggle middle sidebar-toggle" data-feather="align-center"></i>
            </div>
        </div>

        <div class="left-header col-xxl-5 col-xl-6 col-lg-5 col-md-4 col-sm-3 p-0">
            <h6 class="mb-0 f-w-500 f-light">{{ $panelLabel ?? 'Admin panel' }}</h6>
        </div>

        <div class="nav-right col-xxl-7 col-xl-6 col-md-7 col-8 pull-right right-header p-0 ms-auto">
            <ul class="nav-menus">
                {{-- Panel-specific controls (e.g. the seller open/closed switch). --}}
                @stack('panel-actions')
                {{ $panelActions ?? '' }}
                <li>
                    <div class="mode"><i class="moon" data-feather="moon"></i></div>
                </li>
                <li class="profile-nav onhover-dropdown pe-0 py-0">
                    <div class="d-flex profile-media align-items-center">
                        <i data-feather="user" class="f-light"></i>
                        <div class="flex-grow-1 ms-2">
                            <span>{{ auth()->user()?->name }}</span>
                            <p class="mb-0 font-outline">
                                {{ auth()->user()?->role?->label() }}<i class="middle fa fa-angle-down"></i>
                            </p>
                        </div>
                    </div>
                    <ul class="profile-dropdown onhover-show-div">
                        <li>
                            <span class="d-block f-12 f-light">{{ auth()->user()?->email }}</span>
                        </li>
                        <li>
                            <form method="POST" action="{{ route($logoutRoute ?? 'admin.logout') }}">
                                @csrf
                                <button type="submit" class="btn btn-link p-0 text-start">
                                    <i data-feather="log-out"></i><span>Log out</span>
                                </button>
                            </form>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</div>
