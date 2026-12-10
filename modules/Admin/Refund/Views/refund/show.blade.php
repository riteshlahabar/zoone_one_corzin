@php
    use App\Support\IstDate;
    $order = $request->order;
@endphp
<div class="container-fluid">
    <div class="row">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header pb-0 d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <div>
                        <h4 class="mb-1">
                            <a href="{{ route('admin.order.show', ['id' => $order->id]) }}" wire:navigate>{{ $order->order_number }}</a>
                        </h4>
                        <p class="f-light mb-0">
                            {{ $request->seller?->store_name }} · {{ $request->customer?->name }} ·
                            raised {{ IstDate::dateTime($request->created_at) }} IST
                        </p>
                    </div>
                    <span class="badge badge-light-{{ $request->status->colour() }} f-14">{{ $request->status->label() }}</span>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        @foreach ([
                            'Reason' => $request->reason->label(),
                            'Order total' => $order->grandTotal()->format(),
                            'Delivered' => IstDate::dateTime($order->delivered_at) ?: '—',
                            'Order status' => $order->status->label(),
                            'Refunded' => $request->approvedAmount()?->format() ?? '—',
                            'Decided by' => $request->decidedBy?->name ?? '—',
                        ] as $label => $value)
                            <div class="col-md-4">
                                <p class="f-light f-12 mb-1">{{ $label }}</p>
                                <p class="mb-0 f-w-500">{{ $value }}</p>
                            </div>
                        @endforeach
                    </div>

                    <p class="f-light f-12 mb-1 mt-4">Customer note</p>
                    <p style="white-space:pre-line">{{ $request->note ?: 'No note.' }}</p>

                    @if ($request->photo_path)
                        <a class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener"
                           href="{{ route('admin.refund.photo', ['id' => $request->id]) }}">
                            <i class="fa-solid fa-image me-1"></i> View photo
                        </a>
                    @endif

                    @if ($request->decision_note)
                        <p class="f-light f-12 mb-1 mt-4">Decision note</p>
                        <p class="mb-0" style="white-space:pre-line">{{ $request->decision_note }}
                            <span class="f-light d-block f-12">{{ IstDate::dateTime($request->decided_at) }} IST</span>
                        </p>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card">
                <div class="card-header pb-0"><h5 class="mb-0">Decision</h5></div>
                <div class="card-body">
                    @if (! $request->isPending())
                        <p class="f-light mb-0">Decided — nothing more to do.</p>
                    @elseif ($mode === '')
                        <p class="f-light mb-3">
                            Approving marks the order Refunded. Cash orders are recorded only — hand the money back
                            offline. A part refund is allowed up to the order total.
                        </p>
                        <div class="d-grid gap-2">
                            <button type="button" class="btn btn-success" wire:click="openMode('approve')">
                                <i class="fa-solid fa-check me-1"></i> Approve…
                            </button>
                            <button type="button" class="btn btn-outline-danger" wire:click="openMode('reject')">
                                <i class="fa-solid fa-xmark me-1"></i> Reject…
                            </button>
                        </div>
                    @else
                        <form wire:submit="{{ $mode }}" novalidate>
                            @if ($mode === 'approve')
                                <div class="mb-3" data-crud-field="amountRupees">
                                    <label class="form-label" for="amountRupees">Refund amount (₹) <span class="text-danger">*</span></label>
                                    <input id="amountRupees" type="text" inputmode="decimal" class="form-control @error('amountRupees') is-invalid @enderror" wire:model="amountRupees">
                                    <small class="f-light">At most {{ $order->grandTotal()->format() }}.</small>
                                    @error('amountRupees') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                </div>
                            @endif
                            <div class="mb-3" data-crud-field="decisionNote">
                                <label class="form-label" for="decisionNote">
                                    {{ $mode === 'approve' ? 'Note (optional)' : 'Reason' }}
                                    @if ($mode === 'reject') <span class="text-danger">*</span> @endif
                                </label>
                                <textarea id="decisionNote" rows="3" class="form-control @error('decisionNote') is-invalid @enderror" wire:model="decisionNote"></textarea>
                                @error('decisionNote') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn {{ $mode === 'approve' ? 'btn-success' : 'btn-danger' }}" wire:loading.attr="disabled">
                                    {{ $mode === 'approve' ? 'Approve refund' : 'Reject request' }}
                                </button>
                                <button type="button" class="btn btn-light" wire:click="openMode('')">Back</button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
