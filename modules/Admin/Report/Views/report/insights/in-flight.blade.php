<div class="statgrid mb-2">
    <x-panel.stat-card label="Owed to stores in this window" :value="$storeShare" icon="fa-hand-holding-dollar" tone="warning" />
    <x-panel.stat-card label="Still in flight now" :value="$inFlight.' '.Str::plural('order', $inFlight)" icon="fa-truck-fast" tone="info">
        <a href="{{ route('admin.order.index') }}" class="btn btn-outline-primary btn-sm" wire:navigate>View</a>
    </x-panel.stat-card>
</div>
<p class="f-light f-12 mb-3">
    GMV counts delivered orders and completed bookings only — the same rule settlement uses, so these figures and what a
    store was actually paid can never disagree. In-flight orders are today's pipeline, not revenue.
</p>
