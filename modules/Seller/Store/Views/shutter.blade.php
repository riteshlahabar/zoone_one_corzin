{{-- The open/closed shutter. Rendered inside the seller dashboard. --}}
<x-panel.stat-card label="Trading right now" :value="$isOpenNow ? 'Open' : 'Closed'"
    :icon="$isOpenNow ? 'fa-door-open' : 'fa-door-closed'" :tone="$isOpenNow ? 'success' : 'secondary'">
    <x-slot:hint>
        Today: {{ $store->tradingHours()->todayLabel() }} IST
        @if (! $store->is_open)
            · shutter is down, so no orders arrive
        @elseif (! $isOpenNow)
            · shutter is up, but you are outside your trading hours
        @endif
        <a href="{{ route('seller.store.timings') }}" class="d-block mt-1" wire:navigate>
            Change your weekly hours and holidays
        </a>
    </x-slot:hint>

    <span class="form-check form-switch mb-0">
        <input id="store-shutter" class="form-check-input" type="checkbox" role="switch"
            wire:click="toggle" wire:loading.attr="disabled" @checked($store->is_open)>
        <label class="form-check-label visually-hidden" for="store-shutter">
            Accept orders
        </label>
    </span>
</x-panel.stat-card>
