<div class="card sd-section">
    <div class="card-header pb-0">
        <h5 class="mb-0"><i class="fa-solid fa-store me-2 font-info" aria-hidden="true"></i>Your store</h5>
        @sellerMay('seller.store.profile')
            <a href="{{ route('seller.store.profile') }}" class="f-12 f-w-600" wire:navigate>
                Edit <i class="fa-solid fa-pen ms-1" aria-hidden="true"></i>
            </a>
        @endsellerMay
    </div>
    <div class="card-body pt-3">
        <div class="d-flex gap-3 mb-3">
            <i class="fa-solid fa-location-dot font-primary mt-1" aria-hidden="true"></i>
            <p class="mb-0">
                {{ \App\Support\StoreAddress::line($seller) }}
            </p>
        </div>
        <div class="d-flex gap-3">
            <i class="fa-solid fa-truck-fast font-primary mt-1" aria-hidden="true"></i>
            <div>
                <p class="mb-0 f-w-600">{{ match (true) {
                    \App\Support\DeliveryText::appliesTo($seller) => $seller->delivery_type->label(),
                    \App\Support\SellerItemKinds::type($seller)->takesBookings() => 'Bookings',
                    default => 'Enquiries',
                } }}</p>
                <span class="f-12 f-light">
                    Selling to {{ app(\App\Support\CoverageSummary::class)->for($seller) }}
                </span>
            </div>
        </div>
    </div>
</div>
