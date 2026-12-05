{{-- The three things admin may do to an order. Only one panel is ever open:
     the component owns that, so a typed cancellation reason cannot sit behind
     a refund confirmation. --}}
<div class="card">
    <div class="card-header pb-0">
        <h5 class="mb-0">Admin actions</h5>
        <p class="f-light mb-0">
            @if ($panel === '')
                Currently {{ $order->status->label() }}.
            @elseif ($panel === 'cancel')
                Cancelling on the customer's behalf.
            @elseif ($panel === 'force')
                Overriding the state machine.
            @else
                Sending the money back.
            @endif
        </p>
    </div>

    <div class="card-body">
        @if ($panel === 'cancel')
            <div data-crud-field="cancelReason">
                <label class="form-label" for="cancel-reason">
                    Reason <span class="text-danger" aria-hidden="true">*</span>
                    <span class="visually-hidden">required</span>
                </label>
                <textarea id="cancel-reason" rows="4" class="form-control @error('cancelReason') is-invalid @enderror"
                    wire:model="cancelReason" placeholder="The customer and the seller are both shown this."></textarea>
                @error('cancelReason')
                    <div class="d-block invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="d-flex gap-2 mt-3">
                <button type="button" class="btn btn-danger" wire:click="cancelOrder" wire:loading.attr="disabled">
                    Cancel this order
                </button>
                <button type="button" class="btn btn-light" wire:click="closePanel">Back</button>
            </div>
        @elseif ($panel === 'force')
            <div data-crud-field="forceTarget">
                <label class="form-label" for="force-target">
                    Force to <span class="text-danger" aria-hidden="true">*</span>
                    <span class="visually-hidden">required</span>
                </label>
                <select id="force-target" class="form-select @error('forceTarget') is-invalid @enderror"
                    wire:model="forceTarget">
                    <option value="">Select a status…</option>
                    @foreach ($forceOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
                @error('forceTarget')
                    <div class="d-block invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mt-3" data-crud-field="forceReason">
                <label class="form-label" for="force-reason">
                    Reason <span class="text-danger" aria-hidden="true">*</span>
                    <span class="visually-hidden">required</span>
                </label>
                <textarea id="force-reason" rows="4" class="form-control @error('forceReason') is-invalid @enderror"
                    wire:model="forceReason" placeholder="Why the normal flow is being bypassed."></textarea>
                @error('forceReason')
                    <div class="d-block invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="alert alert-warning dark mt-3 mb-0">
                <p class="mb-0 f-12">
                    This ignores the transition table. Forcing an order to Delivered makes it
                    payout-eligible, so the reason is the only record of why it happened.
                </p>
            </div>

            <div class="d-flex gap-2 mt-3">
                <button type="button" class="btn btn-warning" wire:click="forceStatus" wire:loading.attr="disabled">
                    Force the status
                </button>
                <button type="button" class="btn btn-light" wire:click="closePanel">Back</button>
            </div>
        @elseif ($panel === 'refund')
            <p class="mb-1">
                {{ $refundable?->amount()->format() ?? '—' }} goes back to {{ $order->customer->name }}.
            </p>
            <p class="f-light f-12">
                The whole order is refunded; v1 has no partial refund. Once the provider confirms,
                the order becomes Refunded and nothing further can be done to it.
            </p>

            <div class="d-flex gap-2 mt-3">
                <button type="button" class="btn btn-danger" wire:click="refundOrder" wire:loading.attr="disabled">
                    Send the money back
                </button>
                <button type="button" class="btn btn-light" wire:click="closePanel">Back</button>
            </div>
        @else
            <div class="d-grid gap-2">
                @if ($mayCancel)
                    <button type="button" class="btn btn-outline-danger" wire:click="openPanel('cancel')">
                        Cancel this order
                    </button>
                @endif

                @if ($refundable !== null)
                    <button type="button" class="btn btn-outline-warning" wire:click="openPanel('refund')">
                        Refund {{ $refundable->amount()->format() }}
                    </button>
                @endif

                <button type="button" class="btn btn-outline-secondary" wire:click="openPanel('force')">
                    Force a status
                </button>
            </div>

            <p class="f-light f-12 mb-0 mt-3">
                @if ($mayCancel)
                    Cancelling is a normal move and stops at Dispatched — after that only a force
                    can change this order.
                @else
                    A {{ $order->status->label() }} order cannot be cancelled normally. Forcing a
                    status is the only way to move it.
                @endif
            </p>
        @endif
    </div>
</div>
