@php
    use App\Support\IstDate;
    use App\Support\Money;
    $earns = $booking->earnsCommission() && ! $booking->isAwaitingPrice();
@endphp
<div class="container-fluid">
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header pb-0 d-flex justify-content-between">
                    <h5 class="mb-0">{{ $booking->service_name }} — {{ $booking->package_name }}</h5>
                    <span class="badge badge-light-{{ $booking->status->colour() }}" data-booking-status>{{ $booking->status->label() }}</span>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6"><p class="f-light f-12 mb-1">Provider</p><p class="mb-0">{{ $booking->seller->store_name }} · {{ $booking->seller->phone }}</p></div>
                        <div class="col-md-6"><p class="f-light f-12 mb-1">Customer</p><p class="mb-0">{{ $booking->customer->name }} · {{ $booking->contact_phone }}</p></div>
                        <div class="col-md-6"><p class="f-light f-12 mb-1">Scheduled</p><p class="mb-0">{{ IstDate::dateTime($booking->starts_at) }} IST</p></div>
                        <div class="col-md-6"><p class="f-light f-12 mb-1">Category</p><p class="mb-0">{{ $booking->service?->category?->parent?->name }} › {{ $booking->service?->category?->name }}</p></div>
                        <div class="col-12">
                            <div class="statgrid mb-0">
                                <x-panel.stat-card label="Total" :value="$booking->total_label" icon="fa-indian-rupee-sign" tone="primary" />
                                <x-panel.stat-card label="Commission" :value="$earns ? Money::fromPaise((int) $booking->commission_paise)->format() : '—'" icon="fa-percent" tone="danger"
                                    :hint="number_format($booking->commission_rate_bps / 100, 2).'%'" />
                                <x-panel.stat-card label="Provider earns" :value="$earns ? Money::fromPaise((int) $booking->seller_payout_paise)->format() : '—'" icon="fa-wallet" tone="success" />
                            </div>
                        </div>
                        <div class="col-12"><p class="f-light f-12 mb-1">Payment</p><p class="mb-0">{{ $booking->payment_method === \App\Models\Booking::PAY_ONLINE ? 'Online' : 'After the service, to the provider' }} · {{ $payment->label() }}</p>
                            @if ($payment->isStopped())<p class="mb-0 f-12 {{ $payment->refundIsOwed() ? 'text-danger' : 'f-light' }}" data-payment-position>{{ $payment->afterCancellingForStaff() }}</p>@endif</div>
                        @if ($booking->status_reason)
                            <div class="col-12"><p class="f-light f-12 mb-1">{{ $booking->statusReasonLabel() }}</p><p class="mb-0">{{ $booking->status_reason }}</p></div>
                        @endif
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-header pb-0"><h5 class="mb-0">Payments</h5></div>
                <div class="card-body table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Gateway</th><th>Order and payment id</th><th>Status</th><th class="text-end">Amount</th></tr></thead>
                        <tbody>
                            @forelse ($payments as $p)
                                <tr><td>{{ $p->gatewayLabel() }}</td><td class="text-break">{{ $p->gateway_order_id }}<div class="crud-under">Payment {{ $p->gateway_payment_id ?? '—' }}</div></td><td class="text-break">{{ $p->status->label() }}@if ($p->gateway_refund_id)<div class="crud-under">Refund {{ $p->gateway_refund_id }}</div>@endif</td><td class="text-end text-nowrap">{{ Money::fromPaise((int) $p->amount_paise)->format() }}</td></tr>
                            @empty
                                <tr><td colspan="4" class="f-light">No online payment for this booking.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card">
                <div class="card-header pb-0"><h5 class="mb-0">History</h5></div>
                <div class="card-body">
                    <ul class="mb-0">
                        @foreach ($booking->events->sortBy('id') as $e)
                            <li>{{ IstDate::dateTime($e->created_at) }} — {{ $e->kind->title() }} ({{ $e->actor->label() }}){{ $e->note ? ': '.$e->note : '' }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header pb-0"><h5 class="mb-0">Cancel booking</h5></div>
                <div class="card-body">
                    @if ($canCancel)
                        <form wire:submit="cancel" novalidate data-admin-cancel>
                            <label class="form-label" for="reason">Reason <span class="text-danger">*</span></label>
                            <textarea id="reason" rows="3" class="form-control @error('reason') is-invalid @enderror" wire:model="reason"></textarea>
                            @error('reason') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            <p class="f-12 f-light mt-2 mb-2">{{ $payment->beforeCancellingForStaff() }}</p>
                            <button type="submit" class="btn btn-danger">Cancel booking</button>
                        </form>
                    @else
                        <p class="mb-0 f-light">This booking is {{ strtolower($booking->status->label()) }} and cannot be cancelled.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
