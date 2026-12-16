@php
    use App\Support\IstDate;
    $order = $request->order;
    $others = $order->refundRequests->where('id', '!=', $request->id);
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
                            'Request type' => $request->request_type->label(),
                            'Reason' => $request->reason->label(),
                            ($request->isPending() ? 'Refund if approved' : 'Requested') => $request->refundFigure()?->format() ?? '—',
                            'Order total' => $order->grandTotal()->format(),
                            'Delivered' => IstDate::dateTime($order->delivered_at) ?: '—',
                            'Order status' => $order->statusLabel(),
                            'Refunded' => $request->approvedAmount()?->format() ?? '—',
                            'Decided by' => $request->decidedBy?->name ?? '—',
                        ] as $label => $value)
                            <div class="col-md-4">
                                <p class="f-light f-12 mb-1">{{ $label }}</p>
                                <p class="mb-0 f-w-500">{{ $value }}</p>
                            </div>
                        @endforeach
                    </div>

                    @if ($request->lines->isNotEmpty())
                        <p class="f-light f-12 mb-1 mt-4">Selected items</p>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead class="table-light">
                                    <tr><th>Item</th><th class="text-end">Qty</th><th class="text-end">Ordered</th><th class="text-end">Amount</th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($request->lines as $requestLine)
                                        <tr>
                                            <td>{{ $requestLine->orderLine?->item_name }}</td>
                                            <td class="text-end">{{ $requestLine->qty }}</td>
                                            <td class="text-end">{{ $requestLine->orderLine?->quantity }}</td>
                                            <td class="text-end">{{ $requestLine->amount()->format() }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    <p class="f-light f-12 mb-1 mt-4">Customer note</p>
                    <p style="white-space:pre-line">{{ $request->note ?: 'No note.' }}</p>

                    @if ($request->photo_path)
                        <a class="btn btn-outline-primary btn-sm" data-viewer="Customer’s photo — request #{{ $request->id }}"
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
            @if ($others->isNotEmpty())
                @include('admin::refund.other-requests', ['others' => $others])
            @endif
        </div>

        <div class="col-xl-4">
            <div class="card">
                <div class="card-header pb-0"><h5 class="mb-0">Decision</h5></div>
                <div class="card-body">
                    @if (! $request->isPending())
                        <p class="f-light mb-0">Decided — nothing more to do.</p>
                    @elseif ($mode === '')
                        @if ($request->isSentButNotRecorded())
                            <p class="text-danger mb-3">The online refund was already sent ({{ $request->gateway_refund_id }}), but saving it failed. Approve again to finish; nothing is sent twice.</p>
                        @endif
                        <p class="f-light mb-3">
                            Approving refunds {{ $quote->amount->format() }}, what the customer paid for
                            {{ $quote->products() }}.
                            @if ($quote->wholeOrder)
                                @if ($order->refundedQuantities($request) === [])
                                    That is the whole order, so it becomes Refunded.
                                @else
                                    {{ $quote->deliveryFee->isZero() ? '' : 'The delivery fee of '.$quote->deliveryFee->format().' is included. ' }}Nothing else of the order is left, so it becomes Refunded.
                                @endif
                            @else
                                The other products are not affected and the order stays Delivered.
                            @endif
                            @if ($online)
                                It goes back to the customer’s online payment.
                            @else
                                This is a cash order: the refund is recorded here and you hand the money back yourself.
                            @endif
                        </p>
                        <div class="d-grid gap-2">
                            <button type="button" class="btn btn-success" wire:click="openMode('approve')">
                                <i class="fa-solid fa-check me-1"></i> Approve…
                            </button>
                            @if ($request->request_type->resolvableWithoutRefund())
                                <button type="button" class="btn btn-outline-primary" wire:click="openMode('resolve')">
                                    <i class="fa-solid fa-box me-1"></i> Resolve without refund…
                                </button>
                            @endif
                            <button type="button" class="btn btn-outline-danger" wire:click="openMode('reject')">
                                <i class="fa-solid fa-xmark me-1"></i> Reject…
                            </button>
                        </div>
                        @if ($request->request_type->resolvableWithoutRefund())
                            <p class="f-light f-12 mt-3 mb-0">
                                Resolving records the decision only: the order stays Delivered and no money moves.
                            </p>
                        @endif
                    @else
                        <form wire:submit="{{ $mode }}" novalidate>
                            @if ($mode === 'approve')
                                <div class="mb-3" data-crud-field="refund">
                                    @foreach ($quote->lines as $refunded)
                                        <div class="d-flex justify-content-between">
                                            <span class="f-light">{{ $refunded->name }} &times; {{ $refunded->qty }}</span>
                                            <span>{{ $refunded->amount()->format() }}</span>
                                        </div>
                                    @endforeach
                                    @unless ($quote->deliveryFee->isZero())
                                        <div class="d-flex justify-content-between">
                                            <span class="f-light">Delivery</span>
                                            <span>{{ $quote->deliveryFee->format() }}</span>
                                        </div>
                                    @endunless
                                    <hr class="my-2">
                                    <div class="d-flex justify-content-between f-w-600">
                                        <span>Refund to customer</span>
                                        <span>{{ $quote->amount->format() }}</span>
                                    </div>
                                    <small class="f-light d-block">
                                        Price paid, GST included, less any coupon. It cannot be changed.
                                        From the store {{ $quote->storeShare->format() }}, commission {{ $quote->commission->format() }}.
                                    </small>
                                    @error('refund') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                </div>
                            @endif
                            <div class="mb-3" data-crud-field="decisionNote">
                                <label class="form-label" for="decisionNote">
                                    {{ ['approve' => 'Note (optional)', 'reject' => 'Reason', 'resolve' => 'How it was resolved'][$mode] }}
                                    @if ($mode !== 'approve') <span class="text-danger">*</span> @endif
                                </label>
                                <textarea id="decisionNote" rows="3" class="form-control @error('decisionNote') is-invalid @enderror" wire:model="decisionNote"></textarea>
                                @error('decisionNote') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            </div>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn {{ ['approve' => 'btn-success', 'reject' => 'btn-danger', 'resolve' => 'btn-primary'][$mode] }}" wire:loading.attr="disabled">
                                    {{ ['approve' => 'Approve refund', 'reject' => 'Reject request', 'resolve' => 'Resolve without refund'][$mode] }}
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
