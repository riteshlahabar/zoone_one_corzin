<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire;

use App\Actions\Catalog\DeleteOwnListingAction;
use App\Actions\Catalog\ToggleStockAction;
use App\Enums\ItemKind;
use App\Exceptions\DeleteBlockedException;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\Item;
use App\Models\Seller;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Support\SellerItemKinds;
use App\Support\SubscriptionGate;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Modules\Seller\Shell\Concerns\StaysOnItsStore;
use Modules\Seller\Shell\Concerns\UsesStoreWords;
use Modules\Seller\Shell\CurrentStore;

/**
 * The spine of the seller's catalog tables — the full list and the stock board.
 *
 * Its whole reason to exist is the scoping. Both screens start from
 * queryForSeller(), and both load a single row through findForSeller(), so
 * neither can reach another store's catalog whatever arrives from the browser.
 * A seller catalog screen that does not extend this is a bug.
 */
#[Layout('cuba.layouts.master')]
abstract class OwnCatalogTable extends DataTable
{
    use StaysOnItsStore, UsesStoreWords;

    public function mount(): void
    {
        // A lodging store has rooms, not items: no catalog screen is its own.
        abort_if(SellerItemKinds::for($this->store()) === [], 404);

        parent::mount();
    }

    /** This screen's own title, columns and actions. */
    abstract protected function catalogConfig(): TableConfig;

    /** Breadcrumb trail under "Catalog". */
    abstract protected function breadcrumb(): string;

    /** Breadcrumb root: the sidebar group this screen sits under. */
    protected function breadcrumbRoot(): string
    {
        return $this->words()->catalogGroup;
    }

    /**
     * The one kind this screen lists, or null for every kind. The services
     * list and a Both store's product list narrow here, so one scoped query
     * and one single-row load serve every catalog screen.
     */
    protected function onlyKind(): ?ItemKind
    {
        return null;
    }

    protected function tableQuery(): Builder
    {
        // Both are read per row: what ZooneOne has decided about it.
        $query = app(ItemRepositoryContract::class)->queryForSeller($this->storeId())->with(['seller', 'changeRequest:id,item_id,status,reason']);
        $kind = $this->onlyKind();

        return $kind === null ? $query : $query->where('kind', $kind->value);
    }

    protected function tableConfig(): TableConfig
    {
        return $this->catalogConfig();
    }

    /** Stock is added up from the options, so it is not a column the kit can sort on. */
    protected function applySort(Builder $query, TableConfig $config): void
    {
        in_array($this->sortColumn, ['stock_total', 'has_stock'], true)
            ? $query->orderByStock($this->sortColumn, $this->sortDirection)->orderBy('id')
            : parent::applySort($query, $config);
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => $this->tableConfig()->title,
            'breadcrumbs' => [['label' => $this->breadcrumbRoot()], ['label' => $this->breadcrumb()]],
        ]);
    }

    /** The kit's table, with the plan notice above it while publishing is gated. */
    protected function listPage(): View
    {
        $config = $this->tableConfig();

        return view('seller-catalog::list', [
            'config' => $config,
            'rows' => $this->rows($config),
            'needsPlan' => ! app(SubscriptionGate::class)->allowsPublishing($this->storeId()),
        ])->layoutData([
            'pageTitle' => $config->title,
            'breadcrumbs' => [['label' => $this->breadcrumbRoot()], ['label' => $this->breadcrumb()]],
        ]);
    }

    /** Subcategories of the store's own category only, and the items that have none. */
    protected function subcategoryFilter(): Filter
    {
        $main = $this->store()->category_id;

        return Filter::select('category_id', 'Subcategory', ($main === null ? [] : [(int) $main => 'No subcategory']) + $this->categoryOptions())
            ->searchable('subcategory');
    }

    /** @return array<int, string> */
    protected function categoryOptions(): array
    {
        return app(CatalogRepositoryContract::class)->storeSubcategoryOptions($this->store());
    }

    /** Listed directly under the store's main category: its Subcategory was left empty. */
    protected function inMainCategory(Item $item): bool
    {
        return (int) $item->category_id === (int) $this->store()->category_id;
    }

    protected function store(): Seller
    {
        return app(CurrentStore::class)->orFail();
    }

    protected function storeId(): int
    {
        return (int) $this->store()->id;
    }

    /**
     * Permanently deletes a listing that was never ordered, booked or
     * reviewed (decision #43); anything else can only be marked unavailable.
     */
    protected function deleteListing(int $id): void
    {
        $item = $this->ownItem($id);

        if ($item === null) {
            session()->flash('error', 'That item is not '.$this->words()->inCatalog.'.');

            return;
        }

        try {
            app(DeleteOwnListingAction::class)->handle($item);
            session()->flash('success', "\"{$item->name}\" was deleted.");
        } catch (DeleteBlockedException) {
            session()->flash('error', "\"{$item->name}\" has orders, bookings or reviews, so it cannot be deleted. Mark it unavailable to take it off sale.");
        }
    }

    /**
     * The one row-action both tables share: the seller's own in-stock flag,
     * flipped straight from the list because it is flipped all day.
     *
     * It reports admin's withdrawal rather than silently doing nothing, since
     * a row that is withdrawn will not sell however the seller marks it.
     */
    protected function toggleStock(int $id): void
    {
        $item = $this->ownItem($id);

        if ($item === null) {
            session()->flash('error', "That {$this->words()->noun} is not {$this->words()->inCatalog}.");

            return;
        }

        $updated = app(ToggleStockAction::class)->handle($item);
        $words = $this->words();

        session()->flash(
            'success',
            match (true) {
                $updated->is_stock_blocked => "\"{$updated->name}\" was updated, but ZooneOne has withdrawn it from sale, so it still will not sell.",
                $updated->isMarkedInStock() && ! $updated->has_stock => $words->countsStock
                    ? "\"{$updated->name}\" is marked in stock, but its quantity is 0. Enter a quantity to sell it."
                    // A row from before food lost its stock count: saving its form clears it.
                    : "\"{$updated->name}\" is marked available, but an old stock count of 0 holds it back. Open it and save it once to clear that.",
                $updated->isMarkedInStock() => "\"{$updated->name}\" is {$words->availableAgain}.",
                default => "\"{$updated->name}\" is marked {$words->unavailable}.",
            },
        );
    }

    /** The only single-row load path on a seller catalog screen. */
    protected function ownItem(int $id): ?Item
    {
        $item = app(ItemRepositoryContract::class)->findForSeller($id, $this->storeId());
        $kind = $this->onlyKind();

        return $kind === null || $item?->kind === $kind ? $item : null;
    }

    /**
     * The bulk gate. Ticked ids arrive from the browser; ids the store does
     * not own are dropped here, so no Action downstream ever sees one.
     *
     * @param  list<int>  $ids
     * @return list<int>
     */
    protected function ownedIds(array $ids): array
    {
        return app(ItemRepositoryContract::class)->idsOwnedBySeller($ids, $this->storeId());
    }
}
