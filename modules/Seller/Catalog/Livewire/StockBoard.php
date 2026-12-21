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
use Illuminate\Database\Eloquent\Builder;

/**
 * Stock and price only — the screen a shop opens at the start of a shift to
 * say what it has today and what it costs.
 *
 * It is a separate screen from the full list rather than a filter on it
 * because the job is different: no SKU, no category, no dates, no add button,
 * and it opens on what is already published, since a draft cannot sell
 * whatever its stock flag says. The narrower the board, the faster the shift.
 *
 * Editing a price here is the bulk percentage, not a per-row input: a Livewire
 * field per row on a long list is a request per keystroke, and the kit has no
 * row-level editor to reuse. A single item's price is changed on its own form.
 */
final class StockBoard extends OwnCatalogTable
{
    use Concerns\DecidesOwnItemsInBulk;
    use WithBulkActions;

    protected function breadcrumb(): string
    {
        return 'Stock & price';
    }

    /** Opens on published rows: nothing else can sell, so nothing else matters here. */
    public function mount(): void
    {
        parent::mount();

        if ($this->filters === []) {
            $this->filters = ['status' => ItemStatus::Published->value];
        }
    }

    protected function catalogConfig(): TableConfig
    {
        return TableConfig::make('Stock & price')
            ->columns([
                Column::text('name', 'Item')->clamp()->sortable()->searchable(),
                Column::text('unit_label', 'Unit'),
                Column::money('price_paise', 'Price')->sortable(),
                Column::number('stock_total', 'Qty')->sortable(),
                Column::boolean('has_stock', 'In stock')->sortable(),
                // Why a row will not sell, in one cell, so a seller is not left
                // guessing which of the three conditions is the problem.
                Column::view('availability', 'On sale', 'seller-catalog::availability-cell')
                    ->notExportable(),
                Column::badge('status', 'Status')->sortable(),
            ])
            ->filters([
                Filter::select('status', 'Status', ItemStatus::options()),
                Filter::boolean('has_stock', 'In stock')->custom(),
            ])
            ->rowActions([
                RowAction::make('stock', 'In stock / out of stock')->icon('package')->variant('secondary'),
                RowAction::edit('Edit price'),
            ])
            ->bulkActions([
                BulkAction::make('in-stock', 'Mark in stock')->icon('check-circle')->variant('success'),
                BulkAction::make('out-of-stock', 'Mark out of stock')
                    ->icon('slash')->variant('warning')
                    ->confirm(
                        'Mark the selected items out of stock?',
                        'They stop selling immediately. You can put them back at any time.',
                        'Mark out of stock',
                    ),
                BulkAction::make('price', 'Change price')->icon('percent')->variant('primary'),
            ])
            ->bulkView('seller-catalog::bulk-price')
            ->defaultSort('name')
            ->perPage(25)
            ->searchPlaceholder('Item name…')
            ->emptyMessage('Nothing on sale yet. Add an item and it appears here once ZooneOne approves it.')
            ->exportAs('my-stock');
    }

    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        if ($key === 'has_stock') {
            (bool) $value
                ? $query->withStockLeft()
                : $query->whereNot(fn (Builder $q) => $q->withStockLeft());
        }
    }

    protected function handleRowAction(string $key, int $id): void
    {
        match ($key) {
            'stock' => $this->toggleStock($id),
            'edit' => $this->openEdit($id),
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
}
