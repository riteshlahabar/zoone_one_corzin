<?php

declare(strict_types=1);

namespace Modules\Admin\Seller\Livewire;

use App\Enums\ItemStatus;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\Seller;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\ItemRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;

/**
 * Vendor Management → Vendor Details → Vendor Listings: one store's products
 * and services, read-only (point 8 / decision 9, 12-12-2026).
 *
 * Listings are managed only in the Seller Panel. Admin cannot add, edit,
 * delete, switch on or off, reprice, import or approve them here.
 */
#[Layout('cuba.layouts.master')]
class SellerListings extends DataTable
{
    #[Locked]
    public int $sellerId;

    #[Locked]
    public string $storeName = '';

    /** The store comes from the route ({id}); the optional parameter keeps DataTable's mount() signature. */
    public function mount(?int $id = null): void
    {
        $seller = $id === null ? null : Seller::query()->find($id);
        abort_if($seller === null, 404);

        $this->sellerId = (int) $seller->id;
        $this->storeName = (string) $seller->store_name;

        parent::mount();
    }

    protected function tableQuery(): Builder
    {
        return app(ItemRepositoryContract::class)->query()->forSeller($this->sellerId);
    }

    protected function tableConfig(): TableConfig
    {
        $seller = Seller::query()->select(['id', 'category_id'])->find($this->sellerId);
        $subcategories = $seller?->category_id === null
            ? []
            : app(CatalogRepositoryContract::class)->subcategoryOptions((int) $seller->category_id);

        return TableConfig::make("Listings — {$this->storeName}")
            ->columns([
                Column::text('name', 'Listing')->clamp()->sortable()->searchable(),
                Column::text('kind', 'Type')->sortable(),
                Column::text('sku', 'SKU')->searchable(),
                Column::text('category.name', 'Subcategory')->searchable(),
                Column::money('price_paise', 'Price')->sortable(),
                Column::badge('status', 'Status')->sortable(),
                Column::boolean('has_stock', 'In stock')->sortable(),
                Column::date('created_at', 'Added')->sortable(),
            ])
            ->filters([
                Filter::select('status', 'Status', ItemStatus::options()),
                Filter::select('category_id', 'Subcategory', $subcategories)->searchable('subcategory'),
                Filter::select('availability', 'Availability', [
                    'sellable' => 'On sale now',
                    'out' => 'Out of stock',
                ])->custom(),
            ])
            ->rowActions([RowAction::view('View')])
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Listing, SKU or subcategory…')
            ->emptyMessage('This store has no listings yet.');
    }

    protected function applySort(Builder $query, TableConfig $config): void
    {
        $this->sortColumn === 'has_stock'
            ? $query->orderByStock('has_stock', $this->sortDirection)->orderBy('id')
            : parent::applySort($query, $config);
    }

    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        if ($key !== 'availability') {
            return;
        }

        match ($value) {
            'sellable' => $query->sellable(),
            'out' => $query->whereNot(fn (Builder $q) => $q->withStockLeft()),
            default => null,
        };
    }

    protected function handleRowAction(string $key, int $id): void
    {
        if ($key === 'view') {
            $this->redirectRoute('admin.seller.listing', ['id' => $this->sellerId, 'itemId' => $id], navigate: true);
        }
    }
}
