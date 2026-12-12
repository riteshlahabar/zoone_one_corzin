<?php

declare(strict_types=1);

namespace Modules\Seller\Wallet\Livewire;

use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Enums\LedgerHoldStatus;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\SellerLedgerRepositoryContract;
use App\Support\Wallet\SellerWallet;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Modules\Seller\Shell\CurrentStore;

/**
 * Wallet → Balance & ledger: the balance tiles over every ledger row.
 *
 * Scoped in the repository by the CurrentStore id — nothing from the browser
 * can widen it. Export, no import: these rows are what ZooneOne recorded,
 * not something a store may type in (same rule as the earnings statement).
 */
#[Layout('cuba.layouts.master')]
final class WalletLedger extends DataTable
{
    protected function tableQuery(): Builder
    {
        return app(SellerLedgerRepositoryContract::class)->queryForSeller($this->sellerId());
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Wallet ledger')
            ->columns([
                Column::dateTime('created_at', 'Date')->sortable(),
                Column::badge('type', 'Type')->sortable(),
                Column::text('order.order_number', 'Order'),
                Column::text('booking.reference', 'Booking'),
                Column::badge('direction', 'Credit / debit')->sortable(),
                Column::money('amount_paise', 'Amount')->sortable(),
                Column::badge('hold_status', 'Hold')->sortable(),
                Column::dateTime('release_at', 'Releases on')->sortable(),
                Column::text('note', 'Note')->searchable(),
            ])
            ->filters([
                Filter::select('type', 'Type', LedgerEntryType::options()),
                Filter::select('hold_status', 'Hold', LedgerHoldStatus::options()),
                Filter::select('direction', 'Credit / debit', LedgerDirection::options()),
                Filter::dateRange('created_at', 'Date'),
            ])
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Note…')
            ->emptyMessage('No wallet entries yet. Each delivered order adds one.')
            ->exportAs('wallet-ledger');
    }

    public function render(): View
    {
        $config = $this->tableConfig();

        return view('seller-wallet::ledger', [
            'summary' => app(SellerWallet::class)->summary($this->sellerId()),
            'config' => $config,
            'rows' => $this->rows($config),
        ])->layoutData([
            'pageTitle' => 'Wallet',
            'breadcrumbs' => [['label' => 'Wallet'], ['label' => 'Balance & ledger']],
        ]);
    }

    private function sellerId(): int
    {
        return (int) app(CurrentStore::class)->orFail()->id;
    }
}
