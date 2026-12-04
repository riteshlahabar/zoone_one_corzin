<div class="container-fluid">
    @if ($pendingKyc)
        <div class="row">
            <div class="col-12">
                <div class="alert alert-light-warning">
                    Some KYC documents are still unverified. Your store trades normally, but keep them up to date.
                </div>
            </div>
        </div>
    @endif

    <div class="row">
        <div class="col-xl-4 col-md-6">
            <div class="card">
                <div class="card-body">
                    <span class="f-light f-12">Trading right now</span>
                    <h4 class="mt-1 mb-0">
                        <span class="badge badge-light-{{ $isOpenNow ? 'success' : 'secondary' }}">
                            {{ $isOpenNow ? 'Open' : 'Closed' }}
                        </span>
                    </h4>
                    <span class="f-12 f-light d-block mt-2">
                        {{ \Illuminate\Support\Str::substr($seller->opens_at, 0, 5) }}
                        to {{ \Illuminate\Support\Str::substr($seller->closes_at, 0, 5) }} IST
                        @unless ($seller->is_open)
                            · manually switched off
                        @endunless
                    </span>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6">
            <div class="card">
                <div class="card-body">
                    <span class="f-light f-12">Minimum order</span>
                    <h4 class="mt-1 mb-0">{{ $minOrder->format() }}</h4>
                    <span class="f-12 f-light d-block mt-2">
                        {{ $seller->min_order_paise === null ? 'Inherited from the category' : 'Set by your store' }}
                    </span>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6">
            <div class="card">
                <div class="card-body">
                    <span class="f-light f-12">Delivery</span>
                    <h4 class="mt-1 mb-0">{{ $seller->delivery_type->label() }}</h4>
                    <span class="f-12 f-light d-block mt-2">
                        Serving {{ rtrim(rtrim((string) $seller->zone_radius_km, '0'), '.') }} km around
                        {{ $seller->city }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ $seller->store_name }}</h5>
                    <span class="f-light f-12">{{ $seller->superCategory->name ?? '—' }}</span>
                </div>
                <div class="card-body">
                    <p class="mb-0">
                        {{ $seller->address_line }}, {{ $seller->city }}, {{ $seller->state }}
                        {{ $seller->pincode }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
