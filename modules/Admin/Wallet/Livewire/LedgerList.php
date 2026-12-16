<?php

declare(strict_types=1);

namespace Modules\Admin\Wallet\Livewire;

use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Enums\LedgerHoldStatus;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\SellerLedgerRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/**
 * Seller wallets → Ledger: every store's wallet entries. Filter by store to
 * read one wallet. Corrections go through "Post adjustment", never an edit.
 * No import: ledger rows are posted by the system or one at a time by hand.
 */
#[Layout('cuba.layouts.master')]
final class LedgerList extends DataTable
{
    protected function tableQuery(): Builder
    {
        return app(SellerLedgerRepositoryContract::class)->query();
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Seller wallet ledger')
            ->columns([
                Column::dateTime('created_at', 'Date')->sortable(),
                Column::text('seller.store_name', 'Store')->clamp()->searchable(),
                Column::badge('type', 'Type')->sortable(),
                Column::text('order.order_number', 'Order')->under('type'),
                Column::text('booking.reference', 'Booking')->under('type'),
                Column::badge('direction', 'Credit / debit')->under('amount_paise')->sortable(),
                Column::money('amount_paise', 'Amount')->sortable(),
                Column::badge('hold_status', 'Hold')->sortable(),
                Column::dateTime('release_at', 'Releases on')->under('hold_status', 'Releases')->sortable(),
                Column::text('note', 'Note')->searchable(),
                Column::text('createdBy.name', 'Posted by')->under('note', 'By'),
            ])
            ->filters([
                Filter::select('seller_id', 'Store', app(SellerRepositoryContract::class)->sellerOptions()),
                Filter::select('type', 'Type', LedgerEntryType::options()),
                Filter::select('direction', 'Credit / debit', LedgerDirection::options()),
                Filter::select('hold_status', 'Hold', LedgerHoldStatus::options()),
                Filter::dateRange('created_at', 'Date'),
            ])
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Store or note…')
            ->emptyMessage('No wallet entries yet. Delivered orders and paid settlements add them.')
            ->createButton('Post adjustment', 'admin.wallet.adjust')
            ->exportAs('seller-wallet-ledger');
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => 'Seller wallet ledger',
            'breadcrumbs' => [['label' => 'Seller wallets'], ['label' => 'Ledger']],
        ]);
    }
}
