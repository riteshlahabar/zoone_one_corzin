<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire;

use App\Actions\Catalog\SetItemsStockAction;
use App\Enums\ItemKind;
use App\Enums\ItemStatus;
use App\Livewire\Crud\Concerns\WithBulkActions;
use App\Livewire\Crud\Config\BulkAction;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Support\SellerItemKinds;
use Illuminate\Contracts\View\View;

/**
 * This store's own services: the item list machinery narrowed to
 * kind = service. Scoping comes from OwnCatalogTable (queryForSeller and
 * findForSeller, store id off the session), so another store's service, a
 * product, or a package row can never be listed, edited or toggled here.
 */
final class ServiceList extends OwnCatalogTable
{
    use Concerns\ImportsOwnServices;
    use WithBulkActions;

    public function mount(): void
    {
        // A Product store has no services; its catalog is the item list.
        if (! SellerItemKinds::allows($this->store(), ItemKind::Service)) {
            $this->redirectRoute('seller.item.index', navigate: true);

            return;
        }

        parent::mount();
    }

    protected function onlyKind(): ?ItemKind
    {
        return ItemKind::Service;
    }

    protected function breadcrumbRoot(): string
    {
        return 'Services';
    }

    protected function breadcrumb(): string
    {
        return 'All services';
    }

    protected function catalogConfig(): TableConfig
    {
        return TableConfig::make('My services')
            ->columns([
                Column::view('image_path', 'Image', 'crud.item-thumb')->notExportable(),
                Column::text('name', 'Service')->clamp()->sortable()->searchable(),
                Column::text('category.name', 'Subcategory')->under('name')->searchable(),
                Column::money('price_paise', 'Starting price')->sortable(),
                Column::money('visit_fee_paise', 'Visit fee')->under('price_paise', 'Visit fee')->sortable(),
                Column::number('duration_min_minutes', 'Shortest (min)')->sortable(),
                Column::number('duration_max_minutes', 'Longest (min)')->under('duration_min_minutes', 'to')->sortable(),
                Column::badge('status', 'Status')->sortable(),
                Column::boolean('is_in_stock', 'Available')->sortable(),
                Column::view('is_stock_blocked', 'ZooneOne', 'seller-catalog::withdrawn-cell')->under('status')->sortable()->notExportable(),
                Column::date('created_at', 'Added')->sortable(),
                // File only: what the import reads, so a sheet can go back in.
                Column::text('slug', 'Slug')->exportOnly(),
                Column::money('compare_at_price_paise', 'Original price')->exportOnly(),
                Column::boolean('serves_at_customer', 'At customer')->exportOnly(),
                Column::boolean('serves_at_provider', 'At provider')->exportOnly(),
            ])
            ->filters([
                Filter::select('status', 'Status', ItemStatus::options()),
                Filter::select('category_id', 'Subcategory', $this->categoryOptions())->searchable('subcategory'),
                Filter::dateRange('created_at', 'Added'),
            ])
            ->rowActions([
                RowAction::edit(),
                RowAction::make('stock', 'Available / unavailable')->icon('package')->variant('secondary'),
                RowAction::delete()->confirm(
                    'Delete this service permanently?',
                    'Only possible if it was never ordered or booked. It is removed from carts and its photos are deleted.',
                    'Delete',
                ),
            ])
            // Point 9: publishing is per store (Store Management); a service is made
            // available or unavailable on its own row.
            ->bulkActions([
                BulkAction::make('in-stock', 'Mark available')->icon('check-circle')->variant('success'),
                BulkAction::make('out-of-stock', 'Mark unavailable')->icon('slash')->variant('warning'),
            ])
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Service or subcategory…')
            ->emptyMessage('You have no services yet. Add a service, or import a file.')
            ->createButton('Add service', 'seller.service.create')
            ->exportAs('my-services')
            ->importable(self::IMPORT_COLUMNS)
            ->importSample(fn (): array => $this->ownServiceSample())
            ->importNotes(self::SAMPLE_NOTES);
    }

    public function render(): View
    {
        return $this->listPage();
    }

    protected function handleRowAction(string $key, int $id): void
    {
        match ($key) {
            'edit' => $this->openEdit($id),
            'stock' => $this->toggleStock($id),
            'delete' => $this->deleteListing($id),
            default => null,
        };
    }

    /** @param  list<int>  $ids  narrowed to this store by setStock() */
    protected function handleBulkAction(string $key, array $ids): void
    {
        match ($key) {
            'in-stock' => $this->setStock($ids, true),
            'out-of-stock' => $this->setStock($ids, false),
            default => null,
        };
    }

    /** @param  list<int>  $ids */
    private function setStock(array $ids, bool $available): void
    {
        $changed = app(SetItemsStockAction::class)->handle($this->ownedIds($ids), $available);

        session()->flash($changed > 0 ? 'success' : 'error', match (true) {
            $changed === 0 => 'Nothing changed: those services were already '.($available ? 'available.' : 'unavailable.'),
            default => $changed.' '.str('service')->plural($changed).' marked '.($available ? 'available.' : 'unavailable.'),
        });

        $this->clearSelection();
    }

    /** Scoped before the redirect, so a foreign id never becomes a URL. */
    private function openEdit(int $id): void
    {
        if ($this->ownItem($id) === null) {
            session()->flash('error', 'That service is not in your catalog.');

            return;
        }

        $this->redirectRoute('seller.service.edit', ['id' => $id], navigate: true);
    }

    /** @return array<int|string, string> */
    private function categoryOptions(): array
    {
        return app(CatalogRepositoryContract::class)->storeSubcategoryOptions($this->store());
    }
}
