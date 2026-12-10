{{-- Wallet balance tiles over the kit's ledger table. Figures from SellerWallet. --}}
<div>
    <div class="container-fluid">
        @include('cuba.layouts.flash')

        <div class="row">
            <div class="col-xl-3 col-md-6">
                <div class="card">
                    <div class="card-body">
                        <span class="f-light f-12">{{ $summary->hasDues() ? 'Dues to ZooneOne' : 'Wallet balance' }}</span>
                        <h4 class="mt-1 mb-0 {{ $summary->hasDues() ? 'txt-danger' : 'txt-success' }}">
                            {{ $summary->hasDues() ? $summary->dues()->format() : $summary->balance->format() }}
                        </h4>
                        <span class="f-12 f-light d-block mt-2">
                            {{ $summary->hasDues() ? 'COD commission you collected and owe' : 'what ZooneOne owes you' }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card">
                    <div class="card-body">
                        <span class="f-light f-12">Available to withdraw</span>
                        <h4 class="mt-1 mb-0">{{ $summary->available()->format() }}</h4>
                        <span class="f-12 f-light d-block mt-2">minimum {{ $summary->minimumWithdrawal->format() }}</span>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card">
                    <div class="card-body">
                        <span class="f-light f-12">Withdrawals pending</span>
                        <h4 class="mt-1 mb-0">{{ $summary->pendingWithdrawals->format() }}</h4>
                        <span class="f-12 f-light d-block mt-2">waiting for ZooneOne</span>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="card">
                    <div class="card-body">
                        <span class="f-light f-12">Settlements pending</span>
                        <h4 class="mt-1 mb-0">{{ $summary->pendingSettlements->format() }}</h4>
                        <span class="f-12 f-light d-block mt-2">built, transfer not yet sent</span>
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
