<?php

declare(strict_types=1);

namespace Modules\Seller\Wallet\Livewire;

use App\Enums\WithdrawalStatus;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\WithdrawalRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Modules\Seller\Shell\CurrentStore;

/**
 * Wallet → Withdrawals: the store's own requests and their outcome. Scoped
 * by the CurrentStore id in the repository. Export only — a request is made
 * one at a time on the form, never imported.
 */
#[Layout('cuba.layouts.master')]
final class WithdrawalList extends DataTable
{
    protected function tableQuery(): Builder
    {
        return app(WithdrawalRepositoryContract::class)
            ->queryForSeller((int) app(CurrentStore::class)->orFail()->id);
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Withdrawals')
            ->columns([
                Column::number('id', '#')->sortable(),
                Column::dateTime('created_at', 'Requested')->sortable(),
                Column::money('amount_paise', 'Amount')->sortable(),
                Column::badge('status', 'Status')->sortable(),
                Column::text('reference', 'Bank reference')->searchable(),
                Column::text('rejection_reason', 'Reason if rejected'),
                Column::dateTime('decided_at', 'Decided')->sortable(),
            ])
            ->filters([
                Filter::select('status', 'Status', WithdrawalStatus::options()),
                Filter::dateRange('created_at', 'Requested'),
            ])
            ->defaultSort('id', 'desc')
            ->searchPlaceholder('Bank reference…')
            ->emptyMessage('No withdrawal requests yet.')
            ->createButton('Request withdrawal', 'seller.wallet.withdraw')
            ->exportAs('withdrawals');
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => 'Withdrawals',
            'breadcrumbs' => [['label' => 'Wallet'], ['label' => 'Withdrawals']],
        ]);
    }
}
