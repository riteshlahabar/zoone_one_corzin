{{-- Admin moves on this order. Only what the state machine allows OrderActor::Admin is offered;
     the Actions re-check on submit. --}}
<div class="card">
    <div class="card-header pb-0">
        <h5 class="mb-0">Admin actions</h5>
        <p class="f-light mb-0">Every move is kept on the order with your name and reason.</p>
    </div>
    <div class="card-body">
        @if ($stepTargets === [] && ! $mayCancel && ! $mayRefund)
            <p class="f-light mb-0">Nothing left to do on a {{ strtolower($order->statusLabel()) }} order.</p>
        @elseif ($panel === '')
            <div class="d-grid gap-2">
                @if ($stepTargets !== [])
                    <button type="button" class="btn btn-outline-primary" wire:click="openPanel('status')">
                        <i class="fa-solid fa-forward-step me-1"></i> Move to next status…
                    </button>
                @endif
                @if ($mayCancel)
                    <button type="button" class="btn btn-outline-danger" wire:click="openPanel('cancel')">
                        <i class="fa-solid fa-ban me-1"></i> Cancel this order…
                    </button>
                @endif
                @if ($mayRefund)
                    <button type="button" class="btn btn-outline-dark" wire:click="openPanel('refund')">
                        <i class="fa-solid fa-rotate-left me-1"></i>
                        {{ $order->payments->contains(fn ($p) => $p->isPaid()) ? 'Refund the payment…' : 'Mark as refunded…' }}
                    </button>
                @endif
            </div>
        @else
            <form wire:submit="{{ ['cancel' => 'cancelOrder', 'status' => 'forceStatus', 'refund' => 'refundOrder'][$panel] }}" novalidate>
                @if ($panel === 'status')
                    <div class="mb-3" data-crud-field="targetStatus">
                        <label class="form-label" for="targetStatus">New status <span class="text-danger">*</span></label>
                        <select id="targetStatus" class="form-select @error('targetStatus') is-invalid @enderror" wire:model="targetStatus">
                            <option value="">Choose…</option>
                            @foreach ($stepTargets as $target)
                                <option value="{{ $target->value }}">{{ $target->label($order->delivery_type) }}</option>
                            @endforeach
                        </select>
                        @error('targetStatus') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>
                @elseif ($panel === 'cancel')
                    <p class="f-12 f-light">Stock on the order goes back to the store.</p>
                @else
                    <p class="f-12 f-light">
                        A captured online payment is sent back through its gateway; otherwise the refund is
                        recorded here and the money is returned offline.
                    </p>
                @endif

                <div class="mb-3" data-crud-field="actionReason">
                    <label class="form-label" for="actionReason">Reason <span class="text-danger">*</span></label>
                    <textarea id="actionReason" rows="3" class="form-control @error('actionReason') is-invalid @enderror" wire:model="actionReason"></textarea>
                    @error('actionReason') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn {{ $panel === 'cancel' ? 'btn-danger' : 'btn-primary' }}" wire:loading.attr="disabled">
                        {{ ['cancel' => 'Cancel order', 'status' => 'Move order', 'refund' => 'Confirm refund'][$panel] }}
                    </button>
                    <button type="button" class="btn btn-light" wire:click="closePanel">Back</button>
                </div>
            </form>
        @endif

        @if ($order->refundRequests->isNotEmpty())
            <hr>
            @foreach ($order->refundRequests as $refundRequest)
                <a class="d-block" href="{{ route('admin.refund.show', ['id' => $refundRequest->id]) }}" wire:navigate>
                    Refund request #{{ $refundRequest->id }}: {{ $refundRequest->status->label() }} →
                </a>
            @endforeach
        @endif
    </div>
</div>
