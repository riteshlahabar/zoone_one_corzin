<?php

declare(strict_types=1);

namespace Modules\Admin\Vendor\Livewire;

use App\Enums\BusinessType;
use App\Enums\SellerStatus;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\SellerAccount;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/**
 * Vendor Management → All Vendors (points 61, 63; multiple stores): one row per
 * seller account — owner, mobile, email, stores, account (KYC) status — with
 * only the decisions its status allows. Each decision opens the vendor's
 * review screen with its reason box. Server-side paging; no password, bank
 * or document data in the list.
 */
#[Layout('cuba.layouts.master')]
class VendorList extends DataTable
{
    protected function tableQuery(): Builder
    {
        return SellerAccount::query()
            ->with(['owner:id,name,email,phone', 'stores:id,seller_account_id,store_name,category_id', 'stores.category:id,name,business_type', 'documents:id,seller_account_id,type'])
            ->withCount(['stores', 'documents' => fn (Builder $q) => $q->asked(), 'documents as unverified_documents_count' => fn (Builder $q) => $q->asked()->whereNull('verified_at')]);
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Vendors')
            ->columns([
                Column::number('id', 'ID')->sortable(),
                Column::text('owner.name', 'Vendor')->searchable(),
                Column::text('owner.phone', 'Mobile')->searchable(),
                Column::text('owner.email', 'Email')->searchable(),
                Column::number('stores_count', 'Stores')->sortable(),
                Column::view('stores', 'Categories', 'admin::vendor.categories-cell')->notExportable(),
                Column::badge('status', 'Account status')->sortable(),
                Column::view('documents_count', 'KYC', 'admin::vendor.kyc-cell')->notExportable(),
                Column::date('created_at', 'Registered')->sortable(),
            ])
            ->filters([
                Filter::select('status', 'Account status', SellerStatus::options()),
                Filter::select('business_type', 'Business type', collect(BusinessType::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all())->custom(),
                Filter::dateRange('created_at', 'Registered'),
            ])
            ->rowActions([
                RowAction::view('Review'),
                RowAction::make('approve', 'Approve')->icon('check')->variant('success')
                    ->visibleWhen(fn ($row) => $row->status === SellerStatus::Pending),
                RowAction::make('reject', 'Reject')->icon('x')->variant('danger')
                    ->visibleWhen(fn ($row) => $row->status === SellerStatus::Pending),
                RowAction::make('suspend', 'Suspend')->icon('pause')->variant('warning')
                    ->visibleWhen(fn ($row) => $row->status === SellerStatus::Approved),
                RowAction::make('reactivate', 'Reactivate')->icon('play')->variant('success')
                    ->visibleWhen(fn ($row) => in_array($row->status, [SellerStatus::Suspended, SellerStatus::Rejected], true)),
            ])
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Vendor, mobile or email…')
            ->emptyMessage('No vendors yet.')
            // Disabled 16-12-2026 at the owner's request:
            // ->createButton('Add Vendor', 'admin.vendor.create')
            ->exportAs('vendors');
    }

    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        if ($key === 'business_type' && ($type = BusinessType::tryFrom((string) $value)) !== null) {
            $query->whereHas('stores', fn (Builder $store) => $store->ofBusinessType($type));
        }
    }

    protected function handleRowAction(string $key, int $id): void
    {
        $params = ['id' => $id, ...(in_array($key, ['reject', 'suspend', 'reactivate'], true) ? ['decide' => $key] : [])];

        $this->redirectRoute('admin.vendor.review', $params, navigate: true);
    }
}
