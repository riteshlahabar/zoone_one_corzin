{{-- Polls for the same reason the incoming queue does: a seller leaves this
     screen open, and a new order must not wait for a manual refresh. No
     websocket — shared hosting cannot hold one open. --}}
<div class="container-fluid" wire:poll.10s>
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
        {{-- Live, not a read-out: the shutter owns the trading state it shows. --}}
        <div class="col-xl-3 col-md-6">
            @livewire('seller.store.shutter')
        </div>

        {{-- The one number that needs acting on, so it is a link, not a tile. --}}
        <div class="col-xl-3 col-md-6">
            <a class="d-block text-decoration-none" href="{{ route('seller.order.incoming') }}" wire:navigate>
                <div class="card">
                    <div class="card-body">
                        <span class="f-light f-12">Waiting on you</span>
                        <h4 class="mt-1 mb-0 {{ $waiting > 0 ? 'txt-danger' : '' }}">{{ $waiting }}</h4>
                        <span class="f-12 f-light d-block mt-2">
                            {{ $waiting === 0 ? 'No orders to accept right now' : 'Accept or reject these' }}
                        </span>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-xl-3 col-md-6">
            <a class="d-block text-decoration-none" href="{{ route('seller.order.active') }}" wire:navigate>
                <div class="card">
                    <div class="card-body">
                        <span class="f-light f-12">In progress</span>
                        <h4 class="mt-1 mb-0">{{ $inProgress }}</h4>
                        <span class="f-12 f-light d-block mt-2">Accepted, not yet delivered</span>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-xl-3 col-md-6">
            <a class="d-block text-decoration-none" href="{{ route('seller.item.stock') }}" wire:navigate>
                <div class="card">
                    <div class="card-body">
                        <span class="f-light f-12">On sale now</span>
                        <h4 class="mt-1 mb-0">{{ $onSale }}</h4>
                        <span class="f-12 f-light d-block mt-2">
                            of {{ $catalogSize }} {{ Str::plural('item', $catalogSize) }} in your catalog
                        </span>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <div class="row">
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

        <div class="col-xl-4 col-md-12">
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
