<?php

declare(strict_types=1);

namespace Modules\Admin\Seller\Livewire;

use App\Enums\BusinessType;
use App\Enums\SellerStatus;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/** Menu 3 — the seller list, with a pending-KYC filter and applied-on dates. */
#[Layout('cuba.layouts.master')]
class SellerList extends DataTable
{
    protected function tableQuery(): Builder
    {
        return app(SellerRepositoryContract::class)->query();
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Sellers')
            ->columns([
                Column::text('store_name', 'Store')->sortable()->searchable(),
                Column::text('owner.name', 'Owner')->searchable(),
                Column::text('category.name', 'Category'),
                Column::text('city', 'City')->sortable()->searchable(),
                Column::text('phone', 'Phone')->searchable(),
                Column::badge('status', 'Status')->sortable(),
                Column::view('kyc', 'KYC', 'admin::seller.kyc-cell')->notExportable(),
                Column::number('documents_count', 'Docs')->sortable(),
                Column::date('created_at', 'Applied on')->sortable(),
                Column::date('approved_at', 'Approved on')->sortable(),
                // What the inactivity sweep reads. Sortable, so "who has gone
                // quiet" is one click rather than a status filter after the fact.
                Column::date('last_active_at', 'Last active')->sortable(),
            ])
            ->filters([
                Filter::select('status', 'Status', SellerStatus::options()),
                Filter::select('business_type', 'Business type', app(CatalogRepositoryContract::class)->businessTypeOptions())->custom(),
                Filter::select('kyc', 'KYC', ['pending' => 'Pending', 'done' => 'All verified'])->custom(),
                Filter::dateRange('created_at', 'Applied'),
            ])
            ->rowActions([
                RowAction::view('Review'),
                RowAction::make('zone', 'Zone and hours')->icon('map-pin')->variant('secondary'),
                RowAction::make('commission', 'Commission override')->icon('percent')->variant('primary'),
            ])
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Store, owner, city or phone…')
            ->emptyMessage('No seller applications yet.')
            ->exportAs('sellers');
    }

    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        if ($key === 'business_type' && ($type = BusinessType::tryFrom((string) $value)) !== null) {
            $query->ofBusinessType($type);

            return;
        }

        if ($key !== 'kyc') {
            return;
        }

        // Pending means no documents at all, or at least one still unverified.
        $value === 'pending'
            ? $query->where(fn (Builder $q) => $q
                ->whereDoesntHave('documents')
                ->orWhereHas('documents', fn (Builder $d) => $d->whereNull('verified_at')))
            : $query->whereHas('documents')
                ->whereDoesntHave('documents', fn (Builder $d) => $d->whereNull('verified_at'));
    }

    protected function handleRowAction(string $key, int $id): void
    {
        $route = match ($key) {
            'view' => 'admin.seller.review',
            'zone' => 'admin.seller.zone',
            'commission' => 'admin.seller.commission',
            default => null,
        };

        if ($route !== null) {
            $this->redirectRoute($route, ['id' => $id], navigate: true);
        }
    }
}
