<div class="card mt-2">
    <div class="card-body d-flex flex-wrap gap-4 align-items-center">
        <div>
            <p class="f-light f-12 mb-1">Owed to stores in this window</p>
            <h5 class="mb-0">{{ $storeShare }}</h5>
        </div>
        <div>
            <p class="f-light f-12 mb-1">Still in flight now</p>
            <h5 class="mb-0">
                {{ $inFlight }} {{ Str::plural('order', $inFlight) }}
                <a href="{{ route('admin.order.index') }}" class="btn btn-link p-0 f-14" wire:navigate>view</a>
            </h5>
        </div>
        <p class="f-light f-12 mb-0 ms-auto" style="max-width:38rem">
            GMV counts delivered orders and completed bookings only — the same rule settlement uses, so these figures and what a
            store was actually paid can never disagree. In-flight orders are today's pipeline, not revenue.
        </p>
    </div>
</div>
