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
use App\Models\Item;
use Illuminate\Database\Eloquent\Builder;
use Modules\Seller\Access\PanelGate;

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
 *
 * Quantities are typed per row (SetsStockQuantities): the boxes are plain
 * inputs, sent only by a Save button, so typing makes no request. A store
 * that counts stock also gets the stock file (ImportsStockFile).
 */
final class StockBoard extends OwnCatalogTable
{
    use Concerns\DecidesOwnItemsInBulk;
    use Concerns\ImportsStockFile;
    use Concerns\SetsStockQuantities;
    use WithBulkActions;

    protected function breadcrumb(): string
    {
        return $this->words()->board;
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
        $words = $this->words();

        $config = TableConfig::make($words->board)
            ->columns([
                Column::text('name', ucfirst($words->noun))->clamp()->sortable()->searchable(),
                Column::text('unit_label', 'Unit'),
                Column::money('price_paise', 'Price')->sortable(),
                ...($words->countsStock ? [$this->quantityColumn()] : []),
                Column::boolean('has_stock', ucfirst($words->available))->sortable(),
                // Why a row will not sell, in one cell, so a seller is not left
                // guessing which of the three conditions is the problem.
                Column::view('availability', 'On sale', 'seller-catalog::availability-cell')
                    ->notExportable(),
                Column::badge('status', 'Status')->sortable(),
            ])
            ->filters([
                Filter::select('status', 'Status', ItemStatus::options()),
                Filter::boolean('has_stock', ucfirst($words->available))->custom(),
            ])
            ->rowActions([
                RowAction::make('stock', ucfirst($words->available).' / '.$words->unavailable)->icon('package')->variant('secondary'),
                // The item's own form belongs to Products.
                ...(app(PanelGate::class)->mayOpen('seller.item.edit') ? [RowAction::edit('Edit price')] : []),
            ])
            ->bulkActions([
                ...$this->availabilityActions(),
                BulkAction::make('price', 'Change price')->icon('percent')->variant('primary'),
            ])
            ->bulkView('seller-catalog::bulk-price')
            ->defaultSort('name')
            ->perPage(25)
            ->searchPlaceholder(ucfirst($words->noun).' name…')
            ->emptyMessage($words->emptyBoard)
            ->exportAs($words->countsStock ? 'my-stock' : 'my-prices');

        return $words->countsStock
            ? $config->toolbar('seller-catalog::stock-toolbar')->importLabel('Upload stock')
                // Item and Variant/Portion match a row that has no SKU.
                ->importable(['sku', 'new_qty'], ['item', 'variant_portion'])
            : $config;
    }

    /** A box per stock row on screen; the export keeps the product's total. */
    private function quantityColumn(): Column
    {
        return Column::view('stock_total', 'Qty', 'seller-catalog::stock-qty-cell')->sortable()
            ->wordedBy(fn (Item $row): string => number_format((float) $row->stock_total));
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
            session()->flash('error', "That {$this->words()->noun} is not {$this->words()->inCatalog}.");

            return;
        }

        $this->redirectRoute('seller.item.edit', ['id' => $id], navigate: true);
    }
}
