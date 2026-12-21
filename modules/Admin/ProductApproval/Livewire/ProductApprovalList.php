<?php

declare(strict_types=1);

namespace Modules\Admin\ProductApproval\Livewire;

use App\Enums\ItemChangeStatus;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\ProductApprovalRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/**
 * New products and changes to live ones that wait for ZooneOne, longest
 * waiting first. Deciding happens on the review page, one product at a time.
 *
 * Export only, no import and no bulk approve, on purpose: a product is
 * approved by somebody who has read it. Editing, deleting and switching a
 * listing stay with its seller.
 */
#[Layout('cuba.layouts.master')]
final class ProductApprovalList extends DataTable
{
    public function mount(): void
    {
        $this->filters += $this->openingFilters();

        parent::mount();
    }

    protected function openingFilters(): array
    {
        return ['approval' => 'waiting'];
    }

    protected function tableQuery(): Builder
    {
        return app(ProductApprovalRepositoryContract::class)->queue();
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Product approvals')
            ->columns([
                Column::view('image_path', 'Image', 'crud.item-thumb')->notExportable(),
                Column::text('name', 'Product')->clamp()->sortable()->searchable(),
                Column::text('sku', 'SKU')->under('name', 'SKU')->searchable(),
                Column::text('seller.store_name', 'Store')->clamp()->searchable(),
                Column::text('category.name', 'Subcategory')->searchable(),
                Column::text('category.parent.name', 'Category')->under('category.name'),
                Column::money('price_paise', 'Price')->sortable(),
                Column::text('approval_label', 'Status'),
                Column::text('rejection_reason', 'Reason')->under('approval_label'),
                Column::dateTime('approval_requested_at', 'Sent')->sortable(),
            ])
            ->filters([
                Filter::select('approval', 'Status', [
                    'waiting' => 'Waiting: all',
                    'new' => 'Waiting: new products',
                    'changed' => 'Waiting: changed after approval',
                    'rejected' => 'Rejected',
                ])->custom(),
                Filter::select('seller_id', 'Store', app(SellerRepositoryContract::class)->sellerOptions()),
                Filter::select('category_id', 'Subcategory', app(CatalogRepositoryContract::class)->allSubcategoryOptions())->searchable('subcategory'),
                Filter::dateRange('approval_requested_at', 'Sent'),
            ])
            ->rowActions([RowAction::view('Review')])
            ->defaultSort('approval_requested_at')
            ->searchPlaceholder('Product, SKU, store or subcategory…')
            ->emptyMessage('No product is waiting for approval.')
            ->exportAs('product-approvals');
    }

    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        if ($key !== 'approval') {
            return;
        }

        match ($value) {
            'waiting' => $query->awaitingApproval(),
            'new' => $query->newForApproval(),
            'changed' => $query->changeInStatus(ItemChangeStatus::Pending),
            'rejected' => $query->approvalRejected(),
            default => null,
        };
    }

    protected function handleRowAction(string $key, int $id): void
    {
        if ($key === 'view') {
            $this->redirectRoute('admin.product-approval.show', ['id' => $id], navigate: true);
        }
    }
}
