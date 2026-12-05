<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire;

use App\Enums\ItemStatus;
use App\Livewire\Crud\Concerns\WithBulkActions;
use App\Livewire\Crud\Config\BulkAction;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Repositories\Contracts\CatalogRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

/**
 * This store's own catalog: list, import, export, and the bulk jobs a shop
 * actually does — reprice a shelf, mark it sold out, send drafts for review.
 *
 * Stock is shown as the two flags the domain keeps rather than one "available"
 * column, because a seller needs to see which of them is holding a row back:
 * its own, which they can fix, or ZooneOne's withdrawal, which they cannot.
 */
final class ItemList extends OwnCatalogTable
{
    use Concerns\DecidesOwnItemsInBulk;
    use Concerns\ImportsOwnItems;
    use WithBulkActions;

    protected function breadcrumb(): string
    {
        return 'All items';
    }

    protected function catalogConfig(): TableConfig
    {
        return TableConfig::make('My catalog')
            ->columns([
                Column::text('name', 'Item')->sortable()->searchable(),
                Column::text('sku', 'SKU')->searchable(),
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
                // Only this store's own vertical, so the filter cannot name a
                // category the store is not allowed to list under anyway.
                Filter::select('category_id', 'Category', $this->categoryOptions()),
                Filter::select('availability', 'Availability', [
                    'sellable' => 'On sale now',
                    'out' => 'Out of stock',
                    'withdrawn' => 'Withdrawn by ZooneOne',
                ])->custom(),
                Filter::dateRange('created_at', 'Added'),
            ])
            ->rowActions([
                RowAction::edit(),
                RowAction::make('stock', 'In stock / out of stock')->icon('package')->variant('secondary'),
            ])
            ->bulkActions([
                BulkAction::make('review', 'Send for review')->icon('send')->variant('primary'),
                BulkAction::make('price', 'Change price')->icon('percent')->variant('primary'),
                BulkAction::make('in-stock', 'Mark in stock')->icon('check-circle')->variant('success'),
                BulkAction::make('out-of-stock', 'Mark out of stock')
                    ->icon('slash')->variant('warning')
                    ->confirm(
                        'Mark the selected items out of stock?',
                        'They stop selling immediately. You can put them back at any time.',
                        'Mark out of stock',
                    ),
            ])
            ->bulkView('seller-catalog::bulk-price')
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Item, SKU or category…')
            ->emptyMessage('Your catalog is empty. Add an item, or import a file.')
            ->createButton('Add item', 'seller.item.create')
            ->exportAs('my-catalog')
            ->importable(self::IMPORT_COLUMNS);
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
        match ($key) {
            // Scoped before the redirect: an id from another store never
            // becomes a URL this panel will then 404 on.
            'edit' => $this->openEdit($id),
            'stock' => $this->toggleStock($id),
            default => null,
        };
    }

    private function openEdit(int $id): void
    {
        if ($this->ownItem($id) === null) {
            session()->flash('error', 'That item is not in your catalog.');

            return;
        }

        $this->redirectRoute('seller.item.edit', ['id' => $id], navigate: true);
    }

    /** @return array<int|string, string> */
    private function categoryOptions(): array
    {
        return app(CatalogRepositoryContract::class)
            ->categoryOptions((int) $this->store()->super_category_id);
    }
}
