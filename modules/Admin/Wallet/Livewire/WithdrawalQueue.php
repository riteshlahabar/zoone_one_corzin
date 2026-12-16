<?php

declare(strict_types=1);

namespace Modules\Admin\Wallet\Livewire;

use App\Enums\WithdrawalStatus;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\SellerBankAccountRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Repositories\Contracts\WithdrawalRepositoryContract;
use App\Support\Wallet\SellerWallet;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/**
 * Seller wallets → Withdrawals: every store's requests. "Decide" opens a
 * panel above the table with the store's bank details and wallet figures,
 * where the request is approved (bank reference) or rejected (reason) — see
 * Concerns\DecidesWithdrawal. No import: a request comes only from a store.
 */
#[Layout('cuba.layouts.master')]
final class WithdrawalQueue extends DataTable
{
    use Concerns\DecidesWithdrawal;

    protected function tableQuery(): Builder
    {
        return app(WithdrawalRepositoryContract::class)->query();
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Withdrawal requests')
            ->columns([
                Column::number('id', '#')->sortable(),
                Column::text('seller.store_name', 'Store')->clamp()->searchable(),
                Column::dateTime('created_at', 'Requested')->sortable(),
                Column::money('amount_paise', 'Amount')->sortable(),
                Column::badge('status', 'Status')->sortable(),
                Column::text('reference', 'Bank reference')->under('status')->searchable(),
                Column::text('rejection_reason', 'Reason if rejected')->under('status'),
                Column::dateTime('decided_at', 'Decided')->sortable(),
                Column::text('decidedBy.name', 'Decided by')->under('decided_at', 'by'),
            ])
            ->filters([
                Filter::select('status', 'Status', WithdrawalStatus::options()),
                Filter::select('seller_id', 'Store', app(SellerRepositoryContract::class)->sellerOptions()),
                Filter::dateRange('created_at', 'Requested'),
            ])
            ->rowActions([RowAction::view('Decide')])
            ->defaultSort('id', 'desc')
            ->searchPlaceholder('Store or bank reference…')
            ->emptyMessage('No withdrawal requests yet.')
            ->exportAs('withdrawal-requests');
    }

    public function render(): View
    {
        $config = $this->tableConfig();
        $request = $this->decidingId > 0 ? app(WithdrawalRepositoryContract::class)->find($this->decidingId) : null;

        return view('admin::wallet.withdrawals', [
            'deciding' => $request,
            'bank' => $request ? app(SellerBankAccountRepositoryContract::class)->findForSeller((int) $request->seller_id) : null,
            'summary' => $request ? app(SellerWallet::class)->summary((int) $request->seller_id) : null,
            'config' => $config,
            'rows' => $this->rows($config),
        ])->layoutData([
            'pageTitle' => 'Withdrawal requests',
            'breadcrumbs' => [['label' => 'Seller wallets'], ['label' => 'Withdrawals']],
        ]);
    }

    protected function handleRowAction(string $key, int $id): void
    {
        if ($key === 'view') {
            $this->openDecision($id);
        }
    }
}
