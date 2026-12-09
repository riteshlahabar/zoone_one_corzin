@php
    use App\Support\IstDate;
@endphp
<div class="container-fluid">
    @include('seller-shell::partials.styles')

    @if ($hiddenForPlan)
        <div class="alert alert-light-danger d-flex align-items-center gap-3 flex-wrap" role="alert">
            <i class="fa-solid fa-eye-slash fs-5 text-danger" aria-hidden="true"></i>
            <div class="flex-grow-1">
                <p class="mb-0 f-w-600">Your store is hidden from customers.</p>
                <p class="mb-0 f-light">Your subscription plan has expired or was never started, so your store, products and services are not shown and cannot take orders.</p>
            </div>
            <a href="{{ route('seller.subscription.index') }}" class="btn btn-danger btn-sm" wire:navigate>Choose a plan</a>
        </div>
    @endif

    @if ($kycState !== null)
        {{-- Informative, not alarming: an approved store already passed the
             compulsory KYC check (App\Support\KycRequirement). --}}
        <div class="alert alert-light-info d-flex align-items-start gap-2" role="status">
            <i class="fa-solid fa-circle-info mt-1" aria-hidden="true"></i>
            <div>
                A KYC document you uploaded is awaiting verification by the marketplace team.
                Your store keeps trading normally meanwhile.
                <a href="{{ route('seller.kyc') }}" class="f-w-600 ms-1" wire:navigate>View KYC documents</a>
            </div>
        </div>
    @endif

    @if ($inactivity !== null)
        {{-- The nightly sweep (sellers:deactivate-inactive) uses the same window. --}}
        <div class="alert alert-light-warning d-flex align-items-center gap-3 flex-wrap" role="status">
            <i class="fa-solid fa-user-clock fs-5" aria-hidden="true"></i>
            <div class="flex-grow-1">
                <b>Stay active to keep your store live.</b>
                If you do not log in or use your seller account for {{ $inactivity['days'] }} days,
                your account is deactivated automatically and only the ZooneOne team can reactivate it.
                Every visit to your panel restarts the timer.
                @if ($inactivity['lastActive'])
                    <span class="d-block f-12 mt-1">Last activity: {{ $inactivity['lastActive'] }} IST</span>
                @endif
            </div>
            <div class="text-center px-3 py-1 rounded bg-white border">
                <div class="fs-4 f-w-700 lh-1 {{ $inactivity['daysLeft'] <= 7 ? 'text-danger' : 'text-warning' }}">
                    {{ $inactivity['daysLeft'] }}
                </div>
                <div class="f-12">{{ Str::plural('day', $inactivity['daysLeft']) }} left</div>
            </div>
        </div>
    @endif

    <div class="card sd-hero sd-row">
        <div class="card-body d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div>
                <p class="mb-1 sd-muted f-12 text-uppercase">{{ $seller->superCategory->name ?? 'Store' }}</p>
                <h3 class="mb-1 text-white">{{ $seller->store_name }}</h3>
                <p class="mb-0 sd-muted">
                    <i class="fa-solid fa-calendar-day me-1" aria-hidden="true"></i>
                    {{ IstDate::now()->format('l') }}, {{ IstDate::dateTime(IstDate::now()) }} IST
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('seller.item.create') }}" class="btn bg-white text-primary f-w-600" wire:navigate>
                    <i class="fa-solid fa-plus me-1" aria-hidden="true"></i> Add item
                </a>
                <a href="{{ route('seller.order.incoming') }}" class="btn btn-outline-light" wire:navigate>
                    <i class="fa-solid fa-inbox me-1" aria-hidden="true"></i> Incoming orders
                </a>
                <a href="{{ route('seller.item.stock') }}" class="btn btn-outline-light" wire:navigate>
                    <i class="fa-solid fa-boxes-stacked me-1" aria-hidden="true"></i> Stock &amp; price
                </a>
                <a href="{{ route('seller.store.timings') }}" class="btn btn-outline-light" wire:navigate>
                    <i class="fa-solid fa-clock me-1" aria-hidden="true"></i> Store timings
                </a>
            </div>
        </div>
    </div>

    @livewire('seller.shell.live-counts')

    <div class="row sd-row">
        {{-- Live, not a read-out: the shutter owns the trading state it shows. --}}
        <div class="col-12 col-sm-6 col-xl-3 sd-fill">
            @livewire('seller.store.shutter')
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            @include('seller-shell::partials.stat-tile', [
                'label' => 'Earned this month',
                'value' => $month->net->format(),
                'sub' => $month->orders.' '.Str::plural('order', $month->orders).' delivered · '.IstDate::now()->format('F Y'),
                'icon' => 'fa-wallet',
                'tone' => 'success',
                'href' => route('seller.payout.index'),
            ])
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            @include('seller-shell::partials.stat-tile', [
                'label' => 'On sale now',
                'value' => $onSale,
                'sub' => 'of '.$catalogSize.' '.Str::plural('item', $catalogSize).' in your catalog',
                'icon' => 'fa-tags',
                'tone' => 'info',
                'href' => route('seller.item.index'),
            ])
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            @include('seller-shell::partials.stat-tile', [
                'label' => 'Minimum order',
                'value' => $minOrder->format(),
                'sub' => $seller->min_order_paise === null ? 'Inherited from the category' : 'Set by your store',
                'icon' => 'fa-cart-shopping',
                'tone' => 'secondary',
            ])
        </div>
    </div>

    <div class="row sd-row">
        <div class="col-12 col-xl-8">
            @include('seller-shell::partials.recent-orders')
        </div>
        <div class="col-12 col-xl-4 d-flex flex-column gap-4">
            @include('seller-shell::partials.low-stock')
            @include('seller-shell::partials.store-card')
        </div>
    </div>
</div>
