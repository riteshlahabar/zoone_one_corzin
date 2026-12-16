<?php

declare(strict_types=1);

namespace Modules\Admin\Wallet\Livewire;

use App\Actions\Wallet\VerifyBankAccountAction;
use App\Exceptions\WalletException;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\SellerBankAccountRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/**
 * Seller wallets → Bank accounts: every store's payout account, masked, with
 * a Verify button. EnsureAdmin guards the screen; VerifyBankAccountAction
 * re-checks the role. No import: a store enters its own bank details.
 */
#[Layout('cuba.layouts.master')]
final class BankAccountList extends DataTable
{
    protected function tableQuery(): Builder
    {
        return app(SellerBankAccountRepositoryContract::class)->query();
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Seller bank accounts')
            ->columns([
                Column::text('account.owner.name', 'Seller')->searchable(),
                Column::view('account_id', 'Stores', 'admin::wallet.account-stores-cell')->notExportable(),
                Column::text('account_holder', 'Account holder')->sortable()->searchable(),
                Column::text('masked_account_number', 'Account number')->under('account_holder'),
                Column::text('ifsc', 'IFSC')->sortable()->searchable(),
                Column::text('bank_name', 'Bank')->under('ifsc')->sortable(),
                Column::text('upi_id', 'UPI ID')->under('ifsc', 'UPI'),
                Column::dateTime('verified_at', 'Verified')->sortable(),
                Column::text('verifiedBy.name', 'Verified by')->under('verified_at', 'by'),
                Column::dateTime('updated_at', 'Last changed')->sortable(),
            ])
            ->filters([Filter::text('ifsc', 'IFSC')])
            ->rowActions([
                RowAction::make('verify', 'Verify')->icon('check')->variant('success')
                    ->confirm('Verify these bank details?', 'Withdrawals for this store will be paid into this account.', 'Verify'),
            ])
            ->defaultSort('updated_at', 'desc')
            ->searchPlaceholder('Store, holder or IFSC…')
            ->emptyMessage('No store has added bank details yet.')
            ->exportAs('seller-bank-accounts');
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => 'Seller bank accounts',
            'breadcrumbs' => [['label' => 'Seller wallets'], ['label' => 'Bank accounts']],
        ]);
    }

    protected function handleRowAction(string $key, int $id): void
    {
        $account = app(SellerBankAccountRepositoryContract::class)->find($id);

        if ($key !== 'verify' || $account === null) {
            return;
        }

        try {
            app(VerifyBankAccountAction::class)->handle($account, auth()->user());
            session()->flash('success', "Bank details for {$account->account->owner->name} verified.");
        } catch (WalletException $e) {
            session()->flash('error', $e->getMessage());
        }
    }
}
