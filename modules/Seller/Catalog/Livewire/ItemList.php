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
use App\Models\Item;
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
    use Concerns\PausesOwnItems;
    use WithBulkActions;

    protected function breadcrumb(): string
    {
        return $this->listsProductsOnly() ? 'All products' : $this->words()->allItems;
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
        return SellerItemKinds::chooses($this->store());
    }

    protected function catalogConfig(): TableConfig
    {
        $words = $this->words();

        return TableConfig::make($this->listsProductsOnly() ? 'My products' : $words->listTitle)
            ->columns([
                Column::view('image_path', 'Image', 'crud.item-thumb')->notExportable(),
                Column::text('name', ucfirst($words->noun))->clamp()->sortable()->searchable(),
                $this->skuColumn(),
                Column::text('category.name', 'Subcategory')->under('name')->searchable(),
                Column::text('unit_label', 'Unit')->under('price_paise', 'per'),
                Column::money('price_paise', 'Price')->sortable(),
                // Price minus purchase price; blank until a cost is entered.
                Column::money('margin_paise', 'Margin')->under('price_paise', 'Margin'),
                // "Published · Paused": the shop's pause never hides what ZooneOne decided.
                Column::badge('status', 'Status')->wordedBy(fn (Item $item): string => $item->sellerStatusLabel().($item->is_paused ? ' · Paused' : ''))->sortable(),
                Column::view('approval', 'Note from ZooneOne', 'seller-catalog::approval-cell')->under('status')->notExportable(),
                Column::text('rejection_reason', 'Reason from ZooneOne')->exportOnly(),
                Column::view('is_paused', 'Active', 'seller-catalog::pause-cell')->sortable()->notExportable(),
                // On screen a product shows the stock of all its options; in the
                // file every option has its own row, so each carries its own.
                ...$this->stockColumns(),
                Column::number('stock_qty', 'Qty')->exportOnly(),
                Column::boolean('is_in_stock', 'In stock')->exportOnly(),
                Column::view('is_stock_blocked', 'ZooneOne', 'seller-catalog::withdrawn-cell')->under('status')->sortable()->notExportable(),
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
                Filter::select('status', 'Status', [...ItemStatus::options(), 'paused' => 'Paused'])->custom(),
                Filter::select('approval', 'ZooneOne approval', [
                    'waiting' => 'Waiting for approval',
                    'rejected' => 'Rejected',
                ])->custom(),
                // Subcategories of the store's own category only.
                Filter::select('category_id', 'Subcategory', $this->categoryOptions())->searchable('subcategory'),
                Filter::select('availability', 'Availability', [
                    'sellable' => 'On sale now',
                    'out' => ucfirst($words->unavailable),
                    'withdrawn' => 'Withdrawn by ZooneOne',
                ])->custom(),
                Filter::dateRange('created_at', 'Added'),
            ])
            ->rowActions([
                RowAction::edit(),
                RowAction::make('stock', ucfirst($words->available).' / '.$words->unavailable)->icon('package')->variant('secondary'),
                RowAction::delete()->confirm(
                    "Delete this {$words->noun} permanently?",
                    'Only possible if it was never ordered or booked. It is removed from carts and its photos are deleted.',
                    'Delete',
                ),
            ])
            ->bulkActions([
                BulkAction::make('price', 'Change price')->icon('percent')->variant('primary'),
                ...$this->availabilityActions(),
            ])
            ->bulkView('seller-catalog::bulk-price')
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder(ucfirst($words->noun).($words->countsStock ? ', SKU' : '').' or subcategory…')
            ->emptyMessage($words->emptyList)
            ->createButton(...$this->createButton())
            ->exportAs('my-catalog')
            ->importable(...$this->itemImportColumns())
            ->importSample(fn (): array => $this->ownItemSample())
            ->importNotes(self::SAMPLE_NOTES);
    }

    /**
     * On screen only: the file keeps the stock columns the import reads.
     *
     * @return list<Column>
     */
    private function stockColumns(): array
    {
        $available = Column::boolean('has_stock', ucfirst($this->words()->available))->sortable()->notExportable();

        return $this->words()->countsStock
            ? [Column::number('stock_total', 'Qty')->sortable()->notExportable(), $available->under('stock_total', 'In stock:')]
            : [$available];
    }

    /** A dish has no SKU, so it only keeps its place in the file. */
    private function skuColumn(): Column
    {
        $sku = Column::text('sku', 'SKU');

        return $this->words()->countsStock ? $sku->under('name', 'SKU')->searchable() : $sku->exportOnly();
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
        if ($key === 'status') {
            // Paused is the shop's own switch, not a status; any other value must be one.
            if ($value === 'paused') {
                $query->where('is_paused', true);
            } elseif (($status = ItemStatus::tryFrom((string) $value)) !== null) {
                $query->status($status);
            }

            return;
        }

        match ($key === 'approval' ? 'approval-'.$value : $value) {
            'approval-waiting' => $query->awaitingApproval(),
            'approval-rejected' => $query->approvalRejected(),
            'sellable' => $query->sellable(),
            'out' => $query->whereNot(fn (Builder $q) => $q->withStockLeft()),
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
            session()->flash('error', "That {$this->words()->noun} is not {$this->words()->inCatalog}.");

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
        $store = $this->store();

        if (SellerItemKinds::chooses($store)) {
            return ['Add product', 'seller.item.create'];
        }

        return SellerItemKinds::allows($store, ItemKind::Service)
            ? ['Add service', 'seller.service.create']
            : [$this->words()->addItem, 'seller.item.create'];
    }

    /** @return array<int|string, string> */
    private function categoryOptions(): array
    {
        return app(CatalogRepositoryContract::class)->storeSubcategoryOptions($this->store());
    }
}
