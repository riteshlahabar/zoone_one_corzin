<?php

declare(strict_types=1);

namespace Modules\Admin\Catalogue\Livewire;

use App\Enums\BusinessType;
use App\Enums\ItemStatus;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\Category;
use App\Models\Seller;
use App\Repositories\Contracts\ItemRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;

/**
 * Catalogue Management → Products, Food Items or Services (point 69): every
 * vendor's listings of one business type, read-only. Listings stay managed
 * in the Seller Panel (point 8 / decision 9); admin views them here and opens
 * one for its full details. Server-side paging, search and filters.
 */
#[Layout('cuba.layouts.master')]
class CatalogueList extends DataTable
{
    #[Locked]
    public string $type = 'product';

    /** The business type comes from the route; the parameter keeps DataTable's mount() signature. */
    public function mount(?string $type = null): void
    {
        $this->type = BusinessType::tryFrom((string) $type)?->value ?? abort(404);

        parent::mount();
    }

    protected function tableQuery(): Builder
    {
        $type = BusinessType::from($this->type);

        return app(ItemRepositoryContract::class)->query()
            ->with(['seller.owner:id,name', 'category.parent:id,name'])
            ->where('kind', $type->itemKind()->value)
            ->whereHas('category', fn (Builder $category) => $category->ofBusinessType($type));
    }

    protected function tableConfig(): TableConfig
    {
        $type = BusinessType::from($this->type);
        $noun = match ($type) {
            BusinessType::Food => 'Food Items',
            BusinessType::Service => 'Services',
            BusinessType::Product => 'Products',
        };

        return TableConfig::make($noun)
            ->columns([
                Column::view('image_path', 'Image', 'admin::catalogue.thumb-cell'),
                Column::text('name', 'Listing')->sortable()->searchable(),
                Column::text('seller.owner.name', 'Vendor'),
                Column::text('seller.store_name', 'Store')->searchable(),
                Column::text('category.parent.name', 'Category'),
                Column::text('category.name', 'Subcategory')->searchable(),
                Column::view('price_paise', 'Price', 'admin::catalogue.price-cell')->sortable(),
                Column::badge('status', 'Status')->sortable(),
                Column::view('is_in_stock', 'Availability', 'admin::catalogue.availability-cell'),
            ])
            ->filters([
                Filter::select('status', 'Status', ItemStatus::options()),
                // Point 23: by seller's store, marketplace category and subcategory.
                Filter::select('seller_id', 'Store', Seller::query()->orderBy('store_name')->pluck('store_name', 'id')->all()),
                Filter::select('marketplace', 'Category', Category::query()->whereNull('parent_id')
                    ->ofBusinessType($type)->orderBy('name')->pluck('name', 'id')->all())->custom(),
                Filter::select('category_id', 'Subcategory', $this->subcategoryOptions($type)),
                Filter::select('availability', 'Availability', [
                    'sellable' => 'On sale now',
                    'off' => 'Not on sale',
                ])->custom(),
            ])
            ->rowActions([RowAction::view('View')])
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Listing, store or subcategory…')
            ->emptyMessage('No '.strtolower($noun).' are listed yet.');
    }

    protected function applyCustomFilter(Builder $query, string $key, mixed $value): void
    {
        if ($key === 'marketplace') {
            $query->whereHas('category', fn (Builder $c) => $c->where('parent_id', (int) $value));

            return;
        }

        if ($key !== 'availability') {
            return;
        }

        match ($value) {
            'sellable' => $query->sellable(),
            'off' => $query->where(fn (Builder $q) => $q->where('status', '!=', ItemStatus::Published->value)
                ->orWhere('is_in_stock', false)->orWhere('is_stock_blocked', true)),
            default => null,
        };
    }

    protected function handleRowAction(string $key, int $id): void
    {
        $item = app(ItemRepositoryContract::class)->findForAdmin($id);

        if ($key === 'view' && $item !== null) {
            $this->redirectRoute('admin.seller.listing', ['id' => $item->seller_id, 'itemId' => $id], navigate: true);
        }
    }

    /** @return array<int|string, string> Subcategories of every marketplace category of this type. */
    private function subcategoryOptions(BusinessType $type): array
    {
        return Category::query()->whereNotNull('parent_id')->ofBusinessType($type)
            ->with('parent:id,name')->orderBy('name')->get()
            ->mapWithKeys(fn (Category $c): array => [$c->id => ($c->parent?->name ? $c->parent->name.' › ' : '').$c->name])
            ->all();
    }
}
