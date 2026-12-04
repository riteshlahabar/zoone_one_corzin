<?php

declare(strict_types=1);

namespace Modules\Admin\SuperCategory\Livewire;

use App\Actions\Catalog\DeleteSuperCategoryAction;
use App\Enums\DeliveryType;
use App\Enums\DisplayMode;
use App\Exceptions\DeleteBlockedException;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\CatalogRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/** Menu 1 — the vertical list. All table behaviour comes from DataTable. */
#[Layout('cuba.layouts.master')]
class SuperCategoryList extends DataTable
{
    protected function tableQuery(): Builder
    {
        return app(CatalogRepositoryContract::class)->superCategoryQuery();
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Super Categories')
            ->columns([
                Column::number('sort_order', '#')->sortable(),
                Column::text('name', 'Name')->sortable()->searchable(),
                Column::text('slug', 'Slug')->sortable()->searchable(),
                Column::badge('display_mode', 'Display mode'),
                Column::badge('delivery_type', 'Delivery'),
                Column::money('min_order_paise', 'Min order')->sortable(),
                Column::number('categories_count', 'Categories')->sortable(),
                Column::number('sellers_count', 'Sellers')->sortable(),
                Column::boolean('is_active', 'Active')->sortable(),
                Column::text('handler_key', 'Handler')->notExportable(),
            ])
            ->filters([
                Filter::boolean('is_active', 'Active'),
                Filter::select('display_mode', 'Display mode', DisplayMode::options()),
                Filter::select('delivery_type', 'Delivery', DeliveryType::options()),
            ])
            ->rowActions([
                RowAction::edit(),
                RowAction::delete()->confirm(
                    'Delete this super category?',
                    'Deletion is refused while any category, seller or commission slab still uses it. Deactivate it instead.',
                    'Delete',
                ),
            ])
            ->defaultSort('sort_order')
            ->searchPlaceholder('Name or slug…')
            ->emptyMessage('No verticals yet. Create the first one to start the catalog.')
            ->createButton('New super category', 'admin.super-category.create')
            ->exportAs('super-categories');
    }

    protected function handleRowAction(string $key, int $id): void
    {
        $catalog = app(CatalogRepositoryContract::class);
        $superCategory = $catalog->findSuperCategory($id);

        if ($superCategory === null) {
            session()->flash('error', 'That super category no longer exists.');

            return;
        }

        if ($key === 'edit') {
            $this->redirectRoute('admin.super-category.edit', ['id' => $id], navigate: true);

            return;
        }

        if ($key !== 'delete') {
            return;
        }

        try {
            app(DeleteSuperCategoryAction::class)->handle($superCategory);
            session()->flash('success', "\"{$superCategory->name}\" was deleted.");
        } catch (DeleteBlockedException $e) {
            session()->flash('error', $e->getMessage());
        }
    }
}
