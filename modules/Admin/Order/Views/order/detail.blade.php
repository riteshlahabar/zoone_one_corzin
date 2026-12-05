@php
    use App\Support\IstDate;
@endphp
<div class="container-fluid">
    {{-- The layout's banner is only rendered on a full page load, and every
         action here happens over a Livewire update — so the outcome of a
         cancel, a force or a refund is reported inside the component. --}}
    @include('cuba.layouts.flash')

    <div class="row">
        {{-- The order --}}
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header pb-0 d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <div>
                        <h4 class="mb-1">{{ $order->order_number }}</h4>
                        <p class="f-light mb-0">
                            <a href="{{ route('admin.seller.review', ['id' => $order->seller_id]) }}" wire:navigate>
                                {{ $order->seller->store_name }}
                            </a>
                            · {{ $order->customer->name }}
                            · {{ $order->customer->phone ?: 'no phone on file' }}
                            · placed {{ IstDate::dateTime($order->placed_at) ?: 'not yet' }}
                        </p>
                    </div>
                    <span class="badge badge-light-{{ $order->status->colour() }} f-14">
                        {{ $order->status->label() }}
                    </span>
                </div>

                <div class="card-body">
                    @include('admin::order._lines', ['order' => $order])
                </div>
            </div>

            {{-- Fulfilment --}}
            <div class="card">
                <div class="card-header pb-0">
                    <h5 class="mb-0">{{ $order->delivery_type->label() }}</h5>
                </div>
                <div class="card-body">
                    @if ($order->needsDeliveryAddress())
                        <p class="f-light f-12 mb-1">Delivered to</p>
                        <p class="mb-0 f-w-500">{{ $order->delivery_name }} · {{ $order->delivery_phone }}</p>
                        <p class="mb-0">{{ $order->deliveryAddress() ?? 'No address was recorded.' }}</p>
                    @else
                        <p class="mb-0">
                            The customer collects this from {{ $order->seller->store_name }}
                            @if ($order->seller->city)
                                in {{ $order->seller->city }}
                            @endif
                            , so there is no delivery address.
                        </p>
                    @endif
                </div>
            </div>

            {{-- Payments --}}
            <div class="card">
                <div class="card-header pb-0">
                    <h5 class="mb-0">Payments</h5>
                    <p class="f-light mb-0">Every attempt, failures included.</p>
                </div>
                <div class="card-body">
                    @include('admin::order._payments', ['order' => $order])
                </div>
            </div>
        </div>

        {{-- What admin may do, and the money it affects --}}
        <div class="col-xl-4">
            @include('admin::order._powers', [
                'order' => $order,
                'panel' => $panel,
                'mayCancel' => $mayCancel,
                'forceOptions' => $forceOptions,
                'refundable' => $refundable,
            ])

            <div class="card">
                <div class="card-header pb-0">
                    <h5 class="mb-0">Marketplace split</h5>
                    <p class="f-light mb-0">Snapshotted when the order was placed.</p>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <span class="f-light">Items</span>
                        <span>{{ $order->itemsTotal()->format() }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="f-light">Delivery</span>
                        <span>{{ $order->deliveryFee()->format() }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="f-light">ZooneOne commission</span>
                        <span>{{ $order->commissionTotal()->format() }}</span>
                    </div>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between f-w-600">
                        <span>Store payout</span>
                        <span>{{ $order->sellerPayout()->format() }}</span>
                    </div>
                    <p class="f-light f-12 mb-0 mt-3">
                        @if ($order->payoutLine !== null)
                            Already settled on payout #{{ $order->payoutLine->payout_id }}.
                        @elseif ($order->isPayoutEligible())
                            Delivered {{ IstDate::dateTime($order->delivered_at) }} — waiting on a settlement run.
                        @else
                            Counts towards a settlement only once the order is delivered.
                        @endif
                    </p>
                </div>
            </div>

            @if ($order->status_reason)
                <div class="card">
                    <div class="card-body">
                        <p class="f-light f-12 mb-1">Last decision</p>
                        <p class="mb-0">
                            {{ $order->status_reason }}
                            <span class="f-light d-block f-12">
                                {{ $order->statusChangedBy?->name ?? 'System' }} ·
                                {{ IstDate::dateTime($order->status_changed_at) }}
                            </span>
                        </p>
                    </div>
                </div>
            @endif

            <a href="{{ route('admin.order.index') }}" class="btn btn-link p-0" wire:navigate>
                ← Back to orders
            </a>
        </div>
    </div>
</div>
