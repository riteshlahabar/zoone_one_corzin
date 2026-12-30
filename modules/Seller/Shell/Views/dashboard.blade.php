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
                <p class="mb-0 f-light">Your subscription plan has expired or was never started, so your store, products and services are not shown and cannot take {{ $words->orders }}.</p>
            </div>
            <a href="{{ route('seller.subscription.index') }}" class="btn btn-danger btn-sm" wire:navigate>Choose a plan</a>
        </div>
    @endif

    {{-- While a compulsory paper is checked again, the layout's own notice says the store is hidden. --}}
    @if ($kycState !== null && ($panelNotice ?? null) === null)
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
            <div class="text-center px-3 py-1 rounded border">
                <div class="fs-4 f-w-700 lh-1 {{ $inactivity['daysLeft'] <= 7 ? 'text-danger' : 'text-warning' }}">
                    {{ $inactivity['daysLeft'] }}
                </div>
                <div class="f-12">{{ Str::plural('day', $inactivity['daysLeft']) }} left</div>
            </div>
        </div>
    @endif

    <div class="card panel-hero sd-hero">
        <div class="card-body d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div>
                <p class="mb-1 panel-hero-sub f-12 text-uppercase">{{ $seller->category?->name ?? 'Store' }}</p>
                <h3 class="mb-1 text-white">{{ $seller->store_name }}</h3>
                <p class="mb-0 panel-hero-sub">
                    <i class="fa-solid fa-calendar-day me-1" aria-hidden="true"></i>
                    {{ IstDate::now()->format('l') }}, {{ IstDate::dateTime(IstDate::now()) }} IST
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @foreach ($layout->buttons as $button)
                    <a href="{{ route($button['route']) }}" class="btn {{ $loop->first ? 'bg-white text-primary f-w-600' : 'btn-outline-light' }}" wire:navigate>
                        <i class="fa-solid {{ $button['icon'] }} me-1" aria-hidden="true"></i> {{ $button['label'] }}
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    @livewire('seller.shell.live-counts')

    <div class="statgrid">
        {{-- Live, not a read-out: the shutter owns the trading state it shows. --}}
        @sellerMay('seller.store.timings')
        @livewire('seller.store.shutter')
        @endsellerMay
        @if ($layout->earns)
        @sellerMay('seller.payout.index')
        <x-panel.stat-card label="Earned this month" :value="$month->net->format()"
            :hint="$month->countLabel(' · '.IstDate::now()->format('F Y'), $layout->takesBookings)"
            icon="fa-wallet"
            tone="success"
            :href="route('seller.payout.index')" />
        @endsellerMay
        @endif
        @if ($layout->listRoute !== null && app(\Modules\Seller\Access\PanelGate::class)->mayOpen($layout->listRoute))
        <x-panel.stat-card label="On sale now" :value="$onSale"
            :hint="'of '.$catalogSize.' '.Str::plural($words->noun, $catalogSize).' '.$words->inCatalog"
            icon="fa-tags"
            tone="info"
            :href="route($layout->listRoute)" />
        @endif
        {{-- A booking or an enquiry has no minimum order. --}}
        @if (! $layout->takesBookings && $layout->earns && app(\Modules\Seller\Access\PanelGate::class)->mayOpen('seller.store.storefront'))
            <x-panel.stat-card label="Minimum order" :value="$minOrder->format()"
                :hint="$seller->min_order_paise === null ? 'No minimum' : 'Set by your store'"
                icon="fa-cart-shopping"
                tone="secondary" />
        @endif
    </div>

    <div class="row">
        @if ($worksList)
            <div class="col-12 col-xl-8">
                @include($layout->takesBookings ? 'seller-shell::partials.recent-bookings' : 'seller-shell::partials.recent-orders')
            </div>
        @endif
        <div class="col-12 {{ $worksList ? 'col-xl-4' : 'col-xl-8' }}">
            @includeWhen($watchesStock, 'seller-shell::partials.low-stock')
            @include('seller-shell::partials.store-card')
        </div>
    </div>

    @if ($publishFor !== null)
        @livewire('seller.subscription.publish-popup', ['storeId' => (int) $publishFor])
    @endif

    @if ($offerFor !== null)
        @livewire('seller.marketing.add-offer-popup', ['storeId' => $offerFor])
    @endif
</div>
