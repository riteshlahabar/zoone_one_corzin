<?php

declare(strict_types=1);

namespace Modules\Admin\Seller\Livewire;

use App\Enums\SellerEvent;
use App\Enums\UserRole;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\SellerAccountEventRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;

/**
 * The History card on the seller review screen: every recorded action on this
 * one store's account, newest first, filterable by event and date, exportable.
 *
 * Read-only and export-only — these rows are system records, never imported.
 * The seller id is #[Locked], so a tampered payload cannot point the table at
 * another store, and the repository scopes every row to it.
 */
class SellerAccountHistory extends DataTable
{
    #[Locked]
    public int $sellerId = 0;

    /** Optional only to stay a legal override of DataTable::mount(). */
    public function mount(?int $sellerId = null): void
    {
        abort_unless(auth()->user()?->role === UserRole::Admin, 403);
        abort_if($sellerId === null, 404);

        $this->sellerId = $sellerId;

        parent::mount();
    }

    protected function tableQuery(): Builder
    {
        return app(SellerAccountEventRepositoryContract::class)->historyQuery($this->sellerId);
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('History')
            ->columns([
                Column::dateTime('created_at', 'When (IST)')->sortable(),
                Column::badge('event', 'Event')->sortable(),
                Column::text('actor_label', 'By'),
                Column::text('reason', 'Reason')->searchable(),
                Column::text('details', 'Details'),
            ])
            ->filters([
                Filter::select('event', 'Event', SellerEvent::options()),
                Filter::dateRange('created_at', 'Date'),
            ])
            ->defaultSort('created_at', 'desc')
            ->perPage(10)
            ->searchPlaceholder('Search reasons…')
            ->emptyMessage('Nothing has been recorded on this account yet.')
            ->exportAs('seller-'.$this->sellerId.'-history');
    }
}
