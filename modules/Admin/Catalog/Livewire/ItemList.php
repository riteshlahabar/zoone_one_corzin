<?php

declare(strict_types=1);

namespace Modules\Admin\Catalog\Livewire;

use App\Enums\ItemStatus;
use App\Livewire\Crud\Concerns\WithBulkActions;
use App\Livewire\Crud\Config\BulkAction;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/**
 * Menu 5 — every seller's catalog in one list, with import, export and the two
 * bulk decisions (reprice, withdraw from sale).
 *
 * Stock is shown as the two flags the domain actually keeps rather than one
 * "available" column: the seller's own flag and admin's withdrawal are separate
 * facts, and an admin needs to see which of them is holding a row back.
 */
#[Layout('cuba.layouts.master')]
class ItemList extends DataTable
{
    use Concerns\DecidesItemsInBulk;
    use Concerns\ImportsItems;
    use WithBulkActions;

    protected function tableQuery(): Builder
    {
        return app(ItemRepositoryContract::class)->query();
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Catalog')
            ->columns([
                Column::text('name', 'Item')->sortable()->searchable(),
                Column::text('sku', 'SKU')->searchable(),
                Column::text('seller.store_name', 'Store')->searchable(),
                Column::text('category.name', 'Category')->searchable(),
                Column::text('unit_label', 'Unit'),
                Column::money('price_paise', 'Price')->sortable(),
                Column::badge('status', 'Status')->sortable(),
                Column::boolean('is_in_stock', 'In stock')->sortable(),
                Column::boolean('is_stock_blocked', 'Withdrawn')->sortable(),
                Column::date('created_at', 'Added')->sortable(),
            ])
            ->filters([
                Filter::select('status', 'Status', ItemStatus::options()),
                Filter::select('seller_id', 'Store', app(SellerRepositoryContract::class)->sellerOptions()),
                Filter::select(
                    'super_category_id',
                    'Vertical',
                    app(CatalogRepositoryContract::class)->superCategoryOptions(),
                )->on('category.super_category_id'),
                Filter::select('availability', 'Availability', [
                    'sellable' => 'On sale now',
                    'out' => 'Out of stock',
                    'withdrawn' => 'Withdrawn by admin',
                ])->custom(),
                Filter::dateRange('created_at', 'Added'),
            ])
            ->rowActions([
                RowAction::view('Moderate'),
            ])
            ->bulkActions([
                BulkAction::make('price', 'Change price')->icon('percent')->variant('primary'),
                BulkAction::make('withdraw', 'Withdraw from sale')
                    ->icon('slash')->variant('danger')
                    ->confirm(
                        'Withdraw the selected items?',
                        'They stay published but stop selling, and the seller cannot put them back.',
                        'Withdraw',
                    ),
                BulkAction::make('release', 'Return to sale')
                    ->icon('check-circle')->variant('success')
                    ->confirm(
                        'Return the selected items to sale?',
                        'Each one sells again only if it is published and the seller has it in stock.',
                        'Return to sale',
                    ),
            ])
            ->bulkView('admin::catalog.bulk-price')
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Item, SKU, store or category…')
            ->emptyMessage('No catalog items yet. Import a file, or wait for a seller to list one.')
            ->exportAs('catalog')
            ->importable(self::IMPORT_COLUMNS)
            ->importSample(
                ['seller_slug' => 'fresh-mart', 'category_slug' => 'fresh-fruits', 'name' => 'Alphonso Mango', 'slug' => 'alphonso-mango',
                    'sku' => 'MANGO-1KG', 'unit_label' => '1 kg', 'price_rupees' => '349.00', 'is_in_stock' => 'yes'],
                ['seller_slug' => 'fresh-mart', 'category_slug' => 'fresh-fruits', 'name' => 'Robusta Banana', 'slug' => 'robusta-banana',
                    'sku' => 'BANANA-DOZ', 'unit_label' => '1 dozen', 'price_rupees' => '60', 'is_in_stock' => 'yes'],
            )
            ->importNotes([
                'seller_slug' => 'Example only: replace with the slug of an approved store in this marketplace.',
                'category_slug' => 'Example only: replace with the slug of a subcategory of that store\'s marketplace category.',
                'slug' => 'An existing slug in that store updates the item; blank makes one from the name.',
            ]);
    }

    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        if ($key !== 'availability') {
            return;
        }

        match ($value) {
            'sellable' => $query->sellable(),
            'out' => $query->where('is_in_stock', false),
            'withdrawn' => $query->where('is_stock_blocked', true),
            default => null,
        };
    }

    protected function handleRowAction(string $key, int $id): void
    {
        if ($key === 'view') {
            $this->redirectRoute('admin.item.moderate', ['id' => $id], navigate: true);
        }
    }
}
