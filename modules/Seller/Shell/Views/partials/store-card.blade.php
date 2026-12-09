<div class="card sd-section mb-0">
    <div class="card-header pb-0">
        <h5 class="mb-0"><i class="fa-solid fa-store me-2 font-info" aria-hidden="true"></i>Your store</h5>
        <a href="{{ route('seller.store.profile') }}" class="f-12 f-w-600" wire:navigate>
            Edit <i class="fa-solid fa-pen ms-1" aria-hidden="true"></i>
        </a>
    </div>
    <div class="card-body pt-3">
        <div class="d-flex gap-3 mb-3">
            <i class="fa-solid fa-location-dot font-primary mt-1" aria-hidden="true"></i>
            <p class="mb-0">
                {{ $seller->address_line }}, {{ $seller->city }}, {{ $seller->state }} {{ $seller->pincode }}
            </p>
        </div>
        <div class="d-flex gap-3">
            <i class="fa-solid fa-truck-fast font-primary mt-1" aria-hidden="true"></i>
            <div>
                <p class="mb-0 f-w-600">{{ $seller->delivery_type->label() }}</p>
                <span class="f-12 f-light">
                    Serving {{ rtrim(rtrim((string) $seller->zone_radius_km, '0'), '.') }} km around {{ $seller->city }}
                </span>
            </div>
        </div>
    </div>
</div>
