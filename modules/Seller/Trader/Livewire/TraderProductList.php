<?php

declare(strict_types=1);

namespace Modules\Seller\Trader\Livewire;

use App\Actions\Trader\DeleteTraderProductAction;
use App\Actions\Trader\SetTraderProductActiveAction;
use App\Enums\ProduceGrade;
use App\Enums\TradeStock;
use App\Exceptions\DeleteBlockedException;
use App\Exceptions\TraderRefusedException;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\TraderProduct;
use App\Repositories\Contracts\TraderProductRepositoryContract;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Modules\Seller\Shell\Concerns\StaysOnItsStore;

/** Trader → All products: what the open trader supplies. */
#[Layout('cuba.layouts.master')]
final class TraderProductList extends DataTable
{
    use Concerns\ImportsTraderProducts;
    use Concerns\OpensTraderStore;
    use StaysOnItsStore;

    protected function tableQuery(): Builder
    {
        return app(TraderProductRepositoryContract::class)->query($this->owner());
    }

    protected function tableConfig(): TableConfig
    {
        return $this->withImport(TableConfig::make('Products')
            ->columns([
                Column::view('photo_path', 'Photo', 'seller-trader::photo-cell')->notExportable(),
                Column::text('name', 'Product')->sortable()->searchable(),
                Column::text('size_variety', 'Size or variety')->sortable()->searchable(),
                Column::text('grade', 'Grade')->sortable(),
                Column::text('price_label', 'Price')->sortable('price_from')->notExportable(),
                Column::money('price_from_paise', 'Price from')->exportOnly(),
                Column::money('price_to_paise', 'Price to')->exportOnly(),
                Column::text('price_unit', 'Price unit')->exportOnly(),
                Column::text('stock', 'Stock')->sortable(),
                Column::view('active_switch', 'Status', 'seller-trader::active-cell')->sortable('is_active')->notExportable(),
                Column::boolean('is_active', 'Active')->exportOnly(),
            ])
            ->filters([
                Filter::select('grade', 'Grade', ProduceGrade::options()),
                Filter::select('stock', 'Stock', TradeStock::options()),
                Filter::select('is_active', 'Status', ['1' => 'Active', '0' => 'Inactive']),
            ])
            ->rowActions([
                RowAction::edit(),
                RowAction::delete()->confirm('Delete this product?', 'A product with an enquiry cannot be deleted. Switch it to Inactive instead.', 'Delete'),
            ])
            ->defaultSort('name')
            ->searchPlaceholder('Product, size or variety…')
            ->emptyMessage('No products yet. Add one so buyers can ask for it.')
            ->createButton('Add product', 'seller.trader.products.create')
            ->exportAs('trader-products'));
    }

    /** The Active switch in the row. */
    public function setActive(int $id, bool $active, SetTraderProductActiveAction $set): void
    {
        try {
            $product = $set->handle($this->owner(), $id, $active);
        } catch (TraderRefusedException $e) {
            $this->notice = ['variant' => 'danger', 'text' => $e->getMessage()];

            return;
        }

        $this->notice = ['variant' => 'success', 'text' => "\"{$product->name}\" is ".($active
            ? 'Active: customers can see it.'
            : 'Inactive: customers do not see it.')];
    }

    protected function handleRowAction(string $key, int $id): void
    {
        $product = app(TraderProductRepositoryContract::class)->find($id, $this->owner()) ?? abort(404);

        match ($key) {
            'edit' => $this->redirectRoute('seller.trader.products.edit', ['id' => $product->id], navigate: true),
            'delete' => $this->deleteProduct($product),
            default => null,
        };
    }

    private function deleteProduct(TraderProduct $product): void
    {
        try {
            app(DeleteTraderProductAction::class)->handle($this->owner(), (int) $product->id);
            session()->flash('success', "Product \"{$product->name}\" was deleted.");
        } catch (DeleteBlockedException|TraderRefusedException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render(): View
    {
        return parent::render()->layoutData([
            'pageTitle' => 'Products',
            'breadcrumbs' => [['label' => 'Products']],
        ]);
    }
}
