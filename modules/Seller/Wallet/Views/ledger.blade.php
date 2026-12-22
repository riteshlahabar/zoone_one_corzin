{{-- Wallet balance tiles over the kit's ledger table. Figures from SellerWallet. --}}
<div>
    <div class="container-fluid">
        @include('cuba.layouts.flash')

        <div class="statgrid">
            <x-panel.stat-card label="Available to withdraw" :value="$summary->available()->format()" icon="fa-wallet"
                tone="success" :hint="'minimum '.$summary->minimumWithdrawal->format()" />
            @if ($showsHold)
                <x-panel.stat-card label="On hold" :value="$summary->onHold->format()" icon="fa-hourglass-half"
                    tone="warning" hint="online orders inside the return window — release dates below" />
            @endif
            @if ($summary->hasDues())
                <x-panel.stat-card label="Dues to ZooneOne" :value="$summary->dues()->format()" icon="fa-file-invoice-dollar"
                    tone="danger" hint="COD commission you collected and owe" />
            @endif
            <x-panel.stat-card label="Pending payouts" :value="$summary->pendingWithdrawals->add($summary->pendingSettlements)->format()"
                icon="fa-money-bill-transfer" tone="info"
                :hint="'withdrawals '.$summary->pendingWithdrawals->format().' · settlements '.$summary->pendingSettlements->format()" />
        </div>

        <div class="d-flex flex-wrap gap-2 mb-3">
            <a class="btn btn-primary btn-sm" href="{{ route('seller.wallet.withdraw') }}" wire:navigate><i class="fa-solid fa-arrow-up-from-bracket" aria-hidden="true"></i> Request withdrawal</a>
            <a class="btn btn-outline-primary btn-sm" href="{{ route('seller.wallet.withdrawals') }}" wire:navigate><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> My withdrawals</a>
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('seller.wallet.bank') }}" wire:navigate><i class="fa-solid fa-building-columns" aria-hidden="true"></i> Bank details</a>
        </div>
    </div>

    @include('crud.table-page', ['config' => $config, 'rows' => $rows])
</div>
