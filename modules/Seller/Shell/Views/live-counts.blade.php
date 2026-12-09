{{-- Polls on its own: a new order must show without a refresh, and only these
     four tiles need re-rendering for it. No websocket on shared hosting. --}}
<div class="row sd-row" wire:poll.15s>
    <div class="col-12 col-sm-6 col-xl-3">
        @include('seller-shell::partials.stat-tile', [
            'label' => 'Waiting on you',
            'value' => $waiting,
            'sub' => $waiting === 0 ? 'No orders to accept right now' : 'Accept or reject these',
            'icon' => 'fa-bell',
            'tone' => $waiting > 0 ? 'danger' : 'warning',
            'href' => route('seller.order.incoming'),
        ])
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        @include('seller-shell::partials.stat-tile', [
            'label' => 'In progress',
            'value' => $inProgress,
            'sub' => 'Accepted, not yet delivered',
            'icon' => 'fa-truck-fast',
            'tone' => 'primary',
            'href' => route('seller.order.active'),
        ])
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        @include('seller-shell::partials.stat-tile', [
            'label' => "Today's orders",
            'value' => $todayOrders,
            'sub' => 'Received since midnight IST',
            'icon' => 'fa-bag-shopping',
            'tone' => 'info',
        ])
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        @include('seller-shell::partials.stat-tile', [
            'label' => "Today's earnings",
            'value' => $today->net->format(),
            'sub' => $today->orders.' '.Str::plural('order', $today->orders).' delivered today',
            'icon' => 'fa-indian-rupee-sign',
            'tone' => 'success',
            'href' => route('seller.payout.index'),
        ])
    </div>
</div>
