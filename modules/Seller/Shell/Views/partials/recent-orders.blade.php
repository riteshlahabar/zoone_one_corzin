@php
    use App\Support\IstDate;
@endphp
<div class="card sd-section h-100 mb-0">
    <div class="card-header pb-0">
        <h5 class="mb-0"><i class="fa-solid fa-receipt me-2 font-primary" aria-hidden="true"></i>Recent orders</h5>
        <a href="{{ route('seller.order.completed') }}" class="f-12 f-w-600" wire:navigate>
            Order history <i class="fa-solid fa-arrow-right ms-1" aria-hidden="true"></i>
        </a>
    </div>
    <div class="card-body">
        @if ($recentOrders->isEmpty())
            <div class="text-center py-4">
                <i class="fa-solid fa-box-open f-28 f-light d-block mb-2" aria-hidden="true"></i>
                <p class="mb-0 f-light">No orders yet. New orders appear here as soon as they are placed.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Order</th>
                            <th scope="col">Customer</th>
                            <th scope="col">Placed</th>
                            <th scope="col" class="text-end">Total</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentOrders as $order)
                            <tr wire:key="recent-{{ $order->id }}">
                                <td>
                                    <a href="{{ route('seller.order.show', $order->id) }}" class="f-w-600" wire:navigate>
                                        {{ $order->order_number }}
                                    </a>
                                </td>
                                <td>{{ $order->customer?->name ?? $order->delivery_name ?? '—' }}</td>
                                <td class="f-light">{{ IstDate::dateTime($order->placed_at) }}</td>
                                <td class="text-end f-w-600">{{ $order->grandTotal()->format() }}</td>
                                <td>
                                    <span class="badge badge-light-{{ $order->status->colour() }}">
                                        {{ $order->status->label() }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
