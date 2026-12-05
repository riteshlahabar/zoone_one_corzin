{{-- The open/closed shutter. Rendered inside the seller dashboard. --}}
<div class="card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start">
            <div>
                <span class="f-light f-12">Trading right now</span>
                <h4 class="mt-1 mb-0">
                    <span class="badge badge-light-{{ $isOpenNow ? 'success' : 'secondary' }}">
                        {{ $isOpenNow ? 'Open' : 'Closed' }}
                    </span>
                </h4>
            </div>

            <div class="form-check form-switch mb-0">
                <input id="store-shutter" class="form-check-input" type="checkbox" role="switch"
                    wire:click="toggle" wire:loading.attr="disabled" @checked($store->is_open)>
                <label class="form-check-label visually-hidden" for="store-shutter">
                    Accept orders
                </label>
            </div>
        </div>

        <span class="f-12 f-light d-block mt-2">
            {{ \Illuminate\Support\Str::substr($store->opens_at, 0, 5) }}
            to {{ \Illuminate\Support\Str::substr($store->closes_at, 0, 5) }} IST
            @if (! $store->is_open)
                · shutter is down, so no orders arrive
            @elseif (! $isOpenNow)
                · shutter is up, but you are outside your trading window
            @endif
        </span>

        <a href="{{ route('seller.store.timings') }}" class="f-12 d-block mt-1" wire:navigate>
            Change your trading window
        </a>
    </div>
</div>
