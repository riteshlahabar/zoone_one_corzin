<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire;

use App\Actions\Catalog\ToggleStockAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\Item;
use App\Models\Seller;
use App\Repositories\Contracts\ItemRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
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
    /** This screen's own title, columns and actions. */
    abstract protected function catalogConfig(): TableConfig;

    /** Breadcrumb trail under "Catalog". */
    abstract protected function breadcrumb(): string;

    protected function tableQuery(): Builder
    {
        return app(ItemRepositoryContract::class)->queryForSeller($this->storeId());
    }

    protected function tableConfig(): TableConfig
    {
        return $this->catalogConfig();
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => $this->tableConfig()->title,
            'breadcrumbs' => [['label' => 'Catalog'], ['label' => $this->breadcrumb()]],
        ]);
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
            session()->flash('error', 'That item is not in your catalog.');

            return;
        }

        $updated = app(ToggleStockAction::class)->handle($item);

        session()->flash(
            'success',
            match (true) {
                $updated->is_stock_blocked => "\"{$updated->name}\" was updated, but ZooneOne has withdrawn it from sale, so it still will not sell.",
                (bool) $updated->is_in_stock => "\"{$updated->name}\" is back in stock.",
                default => "\"{$updated->name}\" is marked out of stock.",
            },
        );
    }

    /** The only single-row load path on a seller catalog screen. */
    protected function ownItem(int $id): ?Item
    {
        return app(ItemRepositoryContract::class)->findForSeller($id, $this->storeId());
    }
}
