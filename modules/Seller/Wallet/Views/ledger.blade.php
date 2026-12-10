{{-- Wallet balance tiles over the kit's ledger table. Figures from SellerWallet. --}}
<div>
    <div class="container-fluid">
        @include('cuba.layouts.flash')

        <div class="row">
            <div class="col-xl-3 col-md-6">
                <div class="card">
                    <div class="card-body">
                        <span class="f-light f-12">On hold</span>
                        <h4 class="mt-1 mb-0 txt-warning">{{ $summary->onHold->format() }}</h4>
                        <span class="f-12 f-light d-block mt-2">online orders inside the return window — release dates below</span>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card">
                    <div class="card-body">
                        <span class="f-light f-12">Available to withdraw</span>
                        <h4 class="mt-1 mb-0 txt-success">{{ $summary->available()->format() }}</h4>
                        <span class="f-12 f-light d-block mt-2">minimum {{ $summary->minimumWithdrawal->format() }}</span>
                    </div>
                </div>
            </div>

            @if ($summary->hasDues())
                <div class="col-xl-3 col-md-6">
                    <div class="card">
                        <div class="card-body">
                            <span class="f-light f-12">Dues to ZooneOne</span>
                            <h4 class="mt-1 mb-0 txt-danger">{{ $summary->dues()->format() }}</h4>
                            <span class="f-12 f-light d-block mt-2">COD commission you collected and owe</span>
                        </div>
                    </div>
                </div>
            @endif

            <div class="col-xl-3 col-md-6">
                <div class="card">
                    <div class="card-body">
                        <span class="f-light f-12">Pending payouts</span>
                        <h4 class="mt-1 mb-0">{{ $summary->pendingWithdrawals->add($summary->pendingSettlements)->format() }}</h4>
                        <span class="f-12 f-light d-block mt-2">
                            withdrawals {{ $summary->pendingWithdrawals->format() }} · settlements {{ $summary->pendingSettlements->format() }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2 mb-3">
            <a class="btn btn-primary btn-sm" href="{{ route('seller.wallet.withdraw') }}" wire:navigate>Request withdrawal</a>
            <a class="btn btn-outline-primary btn-sm" href="{{ route('seller.wallet.withdrawals') }}" wire:navigate>My withdrawals</a>
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('seller.wallet.bank') }}" wire:navigate>Bank details</a>
        </div>
    </div>

    @include('crud.table-page', ['config' => $config, 'rows' => $rows])
</div>
