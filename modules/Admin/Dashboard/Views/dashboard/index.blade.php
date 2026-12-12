@php
    use App\Enums\SellerStatus;
@endphp
<div class="container-fluid">
    {{-- Point 60: real figures only. Counts of vendors, stores and listings are as of now;
         everything else is for the chosen period (IST). --}}
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header pb-0 d-flex flex-wrap justify-content-between align-items-end gap-3">
                    <div>
                        <h4 class="mb-0">Admin dashboard</h4>
                        <p class="f-light mb-0">
                            {{ \App\Support\IstDate::date($rangeFrom) }} – {{ \App\Support\IstDate::date($rangeTo) }}
                        </p>
                    </div>
                    <div class="d-flex flex-wrap align-items-end gap-2">
                        <div class="btn-group" role="group" aria-label="Period">
                            @foreach (['today' => 'Today', 'week' => 'This week', 'month' => 'This month', 'custom' => 'Custom'] as $key => $label)
                                <button type="button" wire:click="$set('period', '{{ $key }}')"
                                    class="btn btn-sm {{ $period === $key ? 'btn-primary' : 'btn-outline-primary' }}">{{ $label }}</button>
                            @endforeach
                        </div>
                        @if ($period === 'custom')
                            <div data-crud-field="from">
                                <label class="form-label f-12 mb-0" for="dash-from">From</label>
                                <input id="dash-from" type="date" class="form-control form-control-sm @error('from') is-invalid @enderror" wire:model.live="from">
                                @error('from')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div data-crud-field="to">
                                <label class="form-label f-12 mb-0" for="dash-to">To</label>
                                <input id="dash-to" type="date" class="form-control form-control-sm @error('to') is-invalid @enderror" wire:model.live="to">
                                @error('to')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-body pt-2"></div>
            </div>
        </div>
    </div>

    @php
        $groups = [
            'Vendors and stores' => [
                ['Total vendors', $vendors['vendors'], 'fa-users', 'primary', 'admin.seller.index'],
                ['Active vendors', $vendors['activeVendors'], 'fa-user-check', 'success', 'admin.seller.index'],
                ['Pending approvals', $vendors['pendingVendors'], 'fa-user-clock', 'warning', 'admin.seller.index'],
                ['Suspended vendors', $vendors['suspendedVendors'], 'fa-user-slash', 'danger', 'admin.seller.index'],
                ['Total stores', $vendors['stores'], 'fa-store', 'info', 'admin.seller.index'],
                ['Active stores', $vendors['activeStores'], 'fa-shop', 'success', 'admin.seller.index'],
            ],
            'Catalogue' => [
                ['Physical products', $catalogue['products'], 'fa-box', 'primary', 'admin.catalogue.product'],
                ['Food items', $catalogue['food'], 'fa-utensils', 'warning', 'admin.catalogue.food'],
                ['Services', $catalogue['services'], 'fa-screwdriver-wrench', 'info', 'admin.catalogue.service'],
                ['Active listings', $catalogue['active'], 'fa-circle-check', 'success', null],
                ['Inactive listings', $catalogue['inactive'], 'fa-circle-pause', 'danger', null],
            ],
            'Orders and bookings in the period' => [
                ['Product orders', $orders['productOrders'], 'fa-bag-shopping', 'primary', 'admin.order.index'],
                ['Food orders', $orders['foodOrders'], 'fa-bowl-food', 'warning', 'admin.order.index'],
                ['Service bookings', $orders['bookings'], 'fa-calendar-check', 'info', null],
                ['Pending', $orders['pending'], 'fa-hourglass-half', 'warning', null],
                ['Completed', $orders['completed'], 'fa-check-double', 'success', null],
                ['Cancelled', $orders['cancelled'], 'fa-ban', 'danger', null],
            ],
            'Subscriptions' => [
                ['Active subscriptions', $subscriptions['active'], 'fa-id-card', 'success', 'admin.subscription.index'],
                ['Expired subscriptions', $subscriptions['expired'], 'fa-calendar-xmark', 'danger', 'admin.subscription.index'],
                ['Expiring in 7 days', $subscriptions['expiringSoon'], 'fa-calendar-day', 'warning', 'admin.subscription.index'],
                ['Subscription revenue', $subscriptions['revenue']->format(), 'fa-indian-rupee-sign', 'primary', null],
            ],
            'Money in the period' => [
                ['Gross marketplace sales', $finance['gross']->format(), 'fa-cart-shopping', 'info', 'admin.report.sales'],
                ['Commission earned', $finance['commission']->format(), 'fa-percent', 'primary', null],
                ['Subscription revenue', $finance['subscriptions']->format(), 'fa-id-card', 'primary', null],
                ['Platform revenue', $finance['platform']->format(), 'fa-building-columns', 'success', null],
                ['Pending settlements', $finance['pendingSettlement']->format(), 'fa-clock', 'warning', 'admin.payout.index'],
                ['Completed settlements', $finance['settled']->format(), 'fa-money-bill-transfer', 'success', 'admin.payout.index'],
                ['Refunds', $finance['refunds']->format(), 'fa-rotate-left', 'danger', null],
            ],
        ];
    @endphp

    @foreach ($groups as $heading => $tiles)
        <h6 class="mt-3 mb-2 f-light text-uppercase">{{ $heading }}</h6>
        @if ($heading === 'Money in the period')
            <p class="f-light f-12 mb-2">Gross sales are what customers paid; platform revenue is only commission plus subscription fees.</p>
        @endif
        <div class="row g-3">
            @foreach ($tiles as [$label, $value, $icon, $tone, $route])
                <div class="col-xl-3 col-md-6">
                    @if ($route && Route::has($route))<a href="{{ route($route) }}" class="text-decoration-none" wire:navigate>@endif
                        <div class="card h-100 statcard statcard-{{ $tone }} mb-0">
                            <div class="card-body d-flex align-items-center gap-3">
                                <div class="staticon"><i class="fa-solid {{ $icon }}" aria-hidden="true"></i></div>
                                <div>
                                    <h4 class="mb-0 font-{{ $tone }}">{{ $value }}</h4>
                                    <p class="mb-0 f-light">{{ $label }}</p>
                                </div>
                            </div>
                        </div>
                    @if ($route && Route::has($route))</a>@endif
                </div>
            @endforeach
        </div>
    @endforeach

    <div class="row mt-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header pb-0 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Newly registered sellers</h5>
                    <a href="{{ route('admin.seller.index') }}" class="btn btn-outline-primary btn-sm" wire:navigate>All sellers</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col">Store</th>
                                    <th scope="col">Owner</th>
                                    <th scope="col">Category</th>
                                    <th scope="col">City</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Registered</th>
                                    <th scope="col" class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($newSellers as $seller)
                                    <tr wire:key="new-seller-{{ $seller->id }}">
                                        <td class="f-w-600">{{ $seller->store_name }}</td>
                                        <td>{{ $seller->owner?->name ?? '—' }}</td>
                                        <td>{{ $seller->category?->name ?? '—' }}</td>
                                        <td>{{ $seller->city }}</td>
                                        <td><span class="badge badge-light-{{ $seller->status->colour() }}">{{ $seller->status->label() }}</span></td>
                                        <td>{{ \App\Support\IstDate::dateTime($seller->created_at) }}</td>
                                        <td class="text-end">
                                            <a href="{{ route('admin.seller.review', ['id' => $seller->id]) }}" class="btn btn-primary btn-xs" wire:navigate>
                                                {{ $seller->status === $pendingStatus ? 'Review' : 'Open' }}
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center py-4 f-light">No sellers have registered yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    {{-- Tones are the Cuba palette's primary/info/warning/success (the values
         its font-* classes resolve to), so the cards sit in the panel's theme. --}}
    <style>
        .statcard{border:0;border-left:4px solid var(--tone);background:linear-gradient(135deg,var(--tone-soft) 0%,#fff 70%);transition:transform .15s ease,box-shadow .15s ease}
        .statcard:hover{transform:translateY(-3px);box-shadow:0 10px 24px var(--tone-soft)}
        .statcard-primary{--tone:#7366ff;--tone-soft:rgba(115,102,255,.14)}
        .statcard-info{--tone:#40b8f5;--tone-soft:rgba(64,184,245,.14)}
        .statcard-warning{--tone:#ffb829;--tone-soft:rgba(255,184,41,.16)}
        .statcard-success{--tone:#65c15c;--tone-soft:rgba(101,193,92,.15)}
        .statcard-danger{--tone:#fc4438;--tone-soft:rgba(252,68,56,.13)}
        .staticon{width:56px;height:56px;flex:none;border-radius:16px;display:grid;place-items:center;font-size:22px;color:#fff;background:var(--tone);box-shadow:0 6px 14px var(--tone-soft)}
        body.dark-only .statcard{background:linear-gradient(135deg,var(--tone-soft) 0%,transparent 70%)}
    </style>

</div>
