<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire;

use App\Enums\ItemKind;
use App\Enums\ItemStatus;
use App\Livewire\Crud\Concerns\WithBulkActions;
use App\Livewire\Crud\Config\BulkAction;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\ExportHandler;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\ItemVariantRepositoryContract;
use App\Support\SellerItemKinds;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * This store's own catalog: list, import, export, and the bulk jobs a shop
 * actually does — reprice a shelf, mark it sold out, publish leftover drafts.
 *
 * Stock is shown as the two flags the domain keeps rather than one "available"
 * column, because a seller needs to see which of them is holding a row back:
 * its own, which they can fix, or ZooneOne's withdrawal, which they cannot.
 */
final class ItemList extends OwnCatalogTable
{
    use Concerns\DecidesOwnItemsInBulk;
    use Concerns\ImportsOwnItems;
    use Concerns\PublishesOwnItems;
    use WithBulkActions;

    protected function breadcrumb(): string
    {
        return $this->listsProductsOnly() ? 'All products' : 'All items';
    }

    /**
     * A Both store keeps its services on their own list (seller.service.index),
     * so this one narrows to products. A preset store lists what it sells.
     */
    protected function onlyKind(): ?ItemKind
    {
        return $this->listsProductsOnly() ? ItemKind::Product : null;
    }

    private function listsProductsOnly(): bool
    {
        return SellerItemKinds::chooses($this->store()->loadMissing('superCategory'));
    }

    protected function catalogConfig(): TableConfig
    {
        return TableConfig::make($this->listsProductsOnly() ? 'My products' : 'My catalog')
            ->columns([
                Column::text('name', 'Item')->sortable()->searchable(),
                Column::text('sku', 'SKU')->searchable(),
                Column::text('category.name', 'Subcategory')->searchable(),
                Column::text('unit_label', 'Unit'),
                Column::money('price_paise', 'Price')->sortable(),
                // Price minus purchase price; blank until a cost is entered.
                Column::money('margin_paise', 'Margin'),
                Column::badge('status', 'Status')->sortable(),
                Column::view('publish_toggle', 'Publish', 'seller-catalog::publish-cell')->notExportable(),
                Column::number('stock_qty', 'Qty')->sortable(),
                Column::boolean('is_in_stock', 'In stock')->sortable(),
                Column::boolean('is_stock_blocked', 'Withdrawn')->sortable(),
                Column::date('created_at', 'Added')->sortable(),
                // File only: what the import reads, so a sheet can go back in.
                Column::text('slug', 'Slug')->exportOnly(),
                Column::text('parent.slug', 'Variant of')->exportOnly(),
                Column::money('purchase_price_paise', 'Purchase price')->exportOnly(),
                Column::text('hsn_code', 'HSN code')->exportOnly(),
                Column::number('max_per_order', 'Max per order')->exportOnly(),
                Column::text('food_type', 'Food type')->exportOnly(),
            ])
            ->filters([
                Filter::select('status', 'Status', ItemStatus::options()),
                // Subcategories of the store's own category only.
                Filter::select('category_id', 'Subcategory', $this->categoryOptions()),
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
                RowAction::delete()->confirm(
                    'Delete this item permanently?',
                    'Only possible if it was never ordered or booked. It is removed from carts and its photos are deleted.',
                    'Delete',
                ),
            ])
            ->bulkActions([
                BulkAction::make('publish', 'Publish selected')->icon('send')->variant('success'),
                BulkAction::make('unpublish', 'Unpublish selected')->icon('eye-off')->variant('outline-warning'),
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
            ->searchPlaceholder('Item, SKU or subcategory…')
            ->emptyMessage('Your catalog is empty. Add an item, or import a file.')
            ->createButton(...$this->createButton())
            ->exportAs('my-catalog')
            ->importable(self::IMPORT_COLUMNS)
            ->importSample(fn (): array => $this->ownItemSample())
            ->importNotes(self::SAMPLE_NOTES);
    }

    /** The kit's table, with the plan notice above it while publishing is gated. */
    public function render(): View
    {
        return $this->listPage();
    }

    /**
     * The on-screen list shows products only; the file adds each product's
     * variants straight after it, marked in the "Variant of" column.
     */
    public function export(string $format): StreamedResponse
    {
        $config = $this->tableConfig();

        return app(ExportHandler::class)->download(
            query: app(ItemVariantRepositoryContract::class)
                ->withVariantsForExport($this->storeId(), $this->filteredQuery($config)),
            config: $config,
            format: $format,
        );
    }

    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        if ($key !== 'availability') {
            return;
        }

        match ($value) {
            'sellable' => $query->sellable(),
            'out' => $query->where(fn (Builder $q) => $q->where('is_in_stock', false)->orWhere('stock_qty', 0)),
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
            'delete' => $this->deleteListing($id),
            default => null,
        };
    }

    private function openEdit(int $id): void
    {
        $item = $this->ownItem($id);

        if ($item === null) {
            session()->flash('error', 'That item is not in your catalog.');

            return;
        }

        // The row's own kind picks the form, so a Both store's service opens
        // the service form straight away.
        $route = $item->kind === ItemKind::Service ? 'seller.service.edit' : 'seller.item.edit';

        $this->redirectRoute($route, ['id' => $id], navigate: true);
    }

    /**
     * What the add button opens: the product form for a Product store, the
     * service form for a Services store. A Both store's list holds products
     * only, so its button adds a product; services have their own list.
     *
     * @return array{0: string, 1: string}
     */
    private function createButton(): array
    {
        $store = $this->store()->loadMissing('superCategory');

        if (SellerItemKinds::chooses($store)) {
            return ['Add product', 'seller.item.create'];
        }

        return SellerItemKinds::allows($store, ItemKind::Service)
            ? ['Add service', 'seller.service.create']
            : ['Add item', 'seller.item.create'];
    }

    /** @return array<int|string, string> */
    private function categoryOptions(): array
    {
        $categoryId = $this->store()->category_id;

        return $categoryId === null ? [] : app(CatalogRepositoryContract::class)->subcategoryOptions((int) $categoryId);
    }
}
