{{-- Polls on its own: a new order must show without a refresh, and only these
     four tiles need re-rendering for it. No websocket on shared hosting. --}}
<div class="statgrid" wire:poll.15s>
    @if ($worksList)
    <x-panel.stat-card label="Waiting on you" :value="$waiting"
        :hint="$waiting === 0 ? 'No orders to accept right now' : 'Accept or reject these'"
        icon="fa-bell"
        :tone="$waiting > 0 ? 'danger' : 'warning'"
        :href="route('seller.order.incoming')" />
    <x-panel.stat-card label="In progress" :value="$inProgress"
        hint="Accepted, not yet delivered"
        icon="fa-truck-fast"
        tone="primary"
        :href="route('seller.order.active')" />
    <x-panel.stat-card label="Today's orders" :value="$todayOrders"
        hint="Received since midnight IST"
        icon="fa-bag-shopping"
        tone="info" />
    @endif
    @if ($seesEarnings)
    <x-panel.stat-card label="Today's earnings" :value="$today->net->format()"
        :hint="$today->countLabel(' today')"
        icon="fa-indian-rupee-sign"
        tone="success"
        :href="route('seller.payout.index')" />
    @endif
</div>
