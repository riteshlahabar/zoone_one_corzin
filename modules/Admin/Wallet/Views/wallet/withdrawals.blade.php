{{-- Withdrawal queue: the decision panel (when one is open) over the kit's table. --}}
<div>
    <div class="container-fluid">
        @include('cuba.layouts.flash')

        @if ($deciding)
            <h6 class="mb-2">{{ $deciding->seller->store_name }} wallet</h6>
            <div class="statgrid">
                <x-panel.stat-card label="Wallet balance" :value="$summary->balance->format()" icon="fa-wallet" tone="primary" />
                <x-panel.stat-card label="Available" :value="$summary->available()->format()" icon="fa-circle-check" tone="success" />
                <x-panel.stat-card label="On hold" :value="$summary->onHold->format()" icon="fa-hourglass-half" tone="warning" />
                <x-panel.stat-card label="Pending withdrawals" :value="$summary->pendingWithdrawals->format()" icon="fa-money-bill-transfer" tone="info" />
                <x-panel.stat-card label="Pending settlements" :value="$summary->pendingSettlements->format()" icon="fa-building-columns" tone="secondary" />
            </div>
            <div class="row">
                <div class="col-xl-7">
                    <div class="card">
                        <div class="card-header pb-0 d-flex justify-content-between align-items-start">
                            <div>
                                <h5 class="mb-1">Withdrawal #{{ $deciding->id }} · {{ $deciding->amount()->format() }}</h5>
                                <p class="f-light mb-0">{{ $deciding->seller->store_name }} ·
                                    requested {{ \App\Support\IstDate::dateTime($deciding->created_at) }}</p>
                            </div>
                            <span class="badge badge-light-{{ $deciding->status->colour() }}">{{ $deciding->status->label() }}</span>
                        </div>
                        <div class="card-body">
                            @if ($bank)
                                {{-- The full number is shown here only: an admin needs it to send the transfer. --}}
                                <p class="mb-1"><span class="f-light">Pay to</span> {{ $bank->account_holder }}</p>
                                <p class="mb-1"><span class="f-light">Account</span> {{ $bank->account_number }} ·
                                    <span class="f-light">IFSC</span> {{ $bank->ifsc }} · {{ $bank->bank_name }}</p>
                                @if ($bank->upi_id)
                                    <p class="mb-1"><span class="f-light">UPI</span> {{ $bank->upi_id }}</p>
                                @endif
                                <p class="mb-3 {{ $bank->isVerified() ? 'txt-success' : 'txt-danger' }}">
                                    {{ $bank->isVerified() ? 'Bank details verified' : 'Bank details NOT verified — they changed after the request; verify before paying.' }}
                                </p>
                            @else
                                <p class="txt-danger">This store has no bank details on file.</p>
                            @endif

                            @if ($deciding->status->isPending())
                                <div class="row g-3">
                                    <div class="col-md-6" data-crud-field="reference">
                                        <label class="form-label" for="field-reference">Bank reference (UTR) <span class="text-danger">*</span></label>
                                        <input id="field-reference" type="text" class="form-control @error('reference') is-invalid @enderror"
                                            wire:model="reference" placeholder="NEFT/IMPS/UPI reference">
                                        @error('reference')
                                            <div class="d-block invalid-feedback" data-crud-error>{{ $message }}</div>
                                        @enderror
                                        <button type="button" class="btn btn-success btn-sm mt-2" wire:click="approve"
                                            wire:loading.attr="disabled">Approve and debit {{ $deciding->amount()->format() }}</button>
                                    </div>
                                    <div class="col-md-6" data-crud-field="rejectionReason">
                                        <label class="form-label" for="field-rejectionReason">Reason for rejecting <span class="text-danger">*</span></label>
                                        <input id="field-rejectionReason" type="text" class="form-control @error('rejectionReason') is-invalid @enderror"
                                            wire:model="rejectionReason">
                                        @error('rejectionReason')
                                            <div class="d-block invalid-feedback" data-crud-error>{{ $message }}</div>
                                        @enderror
                                        <button type="button" class="btn btn-danger btn-sm mt-2" wire:click="reject"
                                            wire:loading.attr="disabled">Reject</button>
                                    </div>
                                </div>
                            @endif
                            <button type="button" class="btn btn-light btn-sm mt-3" wire:click="closeDecision">Close</button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    @include('crud.table-page', ['config' => $config, 'rows' => $rows])
</div>
