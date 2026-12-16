<?php

declare(strict_types=1);

namespace Modules\Admin\Payout\Livewire;

use App\Enums\PayoutStatus;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\PayoutRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/**
 * Menu 8 — the settlement ledger: every payout ever built, paid or pending.
 *
 * Read-only, and deliberately so. A settlement is built by the run screen and
 * marked paid on its own statement, because both of those are decisions about
 * money that need the lines in front of the operator — neither belongs on a
 * row button in a list.
 *
 * No import either: these rows are what the marketplace computed from its own
 * orders, never something an operator may type in.
 */
#[Layout('cuba.layouts.master')]
class PayoutLedger extends DataTable
{
    protected function tableQuery(): Builder
    {
        return app(PayoutRepositoryContract::class)->ledgerQuery();
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Settlements')
            ->columns([
                Column::number('id', '#')->sortable(),
                Column::text('seller.store_name', 'Store')->clamp()->searchable(),
                Column::date('period_start', 'Period from')->sortable(),
                Column::date('period_end', 'Period to')->under('period_start', 'to')->sortable(),
                Column::number('order_lines_count', 'Orders')->under('period_start', 'Orders:')->sortable(),
                Column::number('booking_lines_count', 'Bookings')->under('period_start', 'Bookings:')->sortable(),
                Column::money('gross_paise', 'Gross')->sortable(),
                Column::money('commission_paise', 'Commission')->under('gross_paise', 'Commission')->sortable(),
                Column::money('net_paise', 'Paid to store')->sortable(),
                Column::badge('status', 'Status')->sortable(),
                Column::text('reference', 'Bank reference')->under('status')->searchable(),
                Column::dateTime('paid_at', 'Paid')->under('status')->sortable(),
                Column::text('paidBy.name', 'Marked by')->under('status', 'by'),
            ])
            ->filters([
                Filter::select('status', 'Status', PayoutStatus::options()),
                Filter::select(
                    'seller_id',
                    'Store',
                    app(SellerRepositoryContract::class)->sellerOptions(),
                ),
                Filter::dateRange('period_end', 'Period ending'),
            ])
            ->rowActions([RowAction::view('Statement')])
            ->defaultSort('id', 'desc')
            ->searchPlaceholder('Store or bank reference…')
            ->emptyMessage('No settlements yet. Build the first one from a settlement run.')
            ->createButton('Settlement run', 'admin.payout.run')
            ->exportAs('settlements');
    }

    protected function handleRowAction(string $key, int $id): void
    {
        if ($key === 'view') {
            $this->redirectRoute('admin.payout.show', ['id' => $id], navigate: true);
        }
    }
}
