<?php

declare(strict_types=1);

namespace Modules\Admin\Attribute\Livewire;

use App\Actions\Catalog\DeleteCatalogAttributeAction;
use App\Enums\AttributeInputType;
use App\Exceptions\DeleteBlockedException;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\CatalogAttribute;
use App\Repositories\Contracts\CatalogRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/** Marketplace Management → Dynamic Attributes (points 14, 49, 99). */
#[Layout('cuba.layouts.master')]
class AttributeList extends DataTable
{
    protected function tableQuery(): Builder
    {
        return CatalogAttribute::query()->with('category.parent')->withCount('options');
    }

    protected function tableConfig(): TableConfig
    {
        return TableConfig::make('Dynamic attributes')
            ->columns([
                Column::text('name', 'Attribute')->sortable()->searchable(),
                Column::text('category.parent.name', 'Category'),
                Column::text('category.name', 'Subcategory')->searchable(),
                Column::text('input_type', 'Input type'),
                Column::number('options_count', 'Options'),
                Column::boolean('is_required', 'Required')->sortable(),
                Column::boolean('is_variation', 'Variations')->sortable(),
                Column::number('sort_order', 'Sort')->sortable(),
            ])
            ->filters([
                Filter::select('category_id', 'Subcategory', app(CatalogRepositoryContract::class)->allSubcategoryOptions())->searchable('subcategory'),
                Filter::select('input_type', 'Input type', AttributeInputType::options()),
            ])
            ->rowActions([
                RowAction::edit(),
                RowAction::delete()->confirm(
                    'Delete this attribute?',
                    'Deletion is refused while any listing has a value for it.',
                    'Delete',
                ),
            ])
            ->defaultSort('name')
            ->searchPlaceholder('Attribute or subcategory…')
            ->emptyMessage('No attributes yet. Add the specifications sellers fill in for a subcategory.')
            ->createButton('New attribute', 'admin.attribute.create')
            ->exportAs('attributes');
    }

    protected function handleRowAction(string $key, int $id): void
    {
        $attribute = CatalogAttribute::query()->find($id);
        if ($attribute === null) {
            session()->flash('error', 'That attribute no longer exists.');

            return;
        }

        if ($key === 'edit') {
            $this->redirectRoute('admin.attribute.edit', ['id' => $id], navigate: true);

            return;
        }

        if ($key !== 'delete') {
            return;
        }

        try {
            app(DeleteCatalogAttributeAction::class)->handle($attribute);
            session()->flash('success', "\"{$attribute->name}\" was deleted.");
        } catch (DeleteBlockedException $e) {
            session()->flash('error', $e->getMessage());
        }
    }
}
