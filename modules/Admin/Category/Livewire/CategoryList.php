<?php

declare(strict_types=1);

namespace Modules\Admin\Category\Livewire;

use App\Actions\Catalog\DeleteCategoryAction;
use App\Exceptions\DeleteBlockedException;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Support\FieldLabel;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Modules\Admin\Category\CategoryLevel;
use Modules\Admin\Category\Livewire\Concerns\ImportsCategories;

/**
 * Menu 2 — the Marketplace Categories list and the Subcategories list. One
 * component; the route says which level it shows. Only the subcategory list
 * names a marketplace category, and only the marketplace list has images.
 */
#[Layout('cuba.layouts.master')]
class CategoryList extends DataTable
{
    use ImportsCategories;

    #[Locked]
    public CategoryLevel $level = CategoryLevel::Marketplace;

    public function mount(?CategoryLevel $level = null): void
    {
        $this->level = $level ?? CategoryLevel::Marketplace;

        parent::mount();
    }

    protected function tableQuery(): Builder
    {
        $catalog = app(CatalogRepositoryContract::class);

        return $this->level->isSubcategory() ? $catalog->subcategoryQuery() : $catalog->marketplaceCategoryQuery();
    }

    protected function tableConfig(): TableConfig
    {
        $catalog = app(CatalogRepositoryContract::class);
        $sub = $this->level->isSubcategory();
        $noun = $this->level->noun();

        $config = TableConfig::make($sub ? 'Subcategories' : 'Marketplace Categories')
            ->columns([
                ...($sub ? [] : [Column::view('image_thumb', 'Image', 'admin::category.image-cell')->notExportable()]),
                Column::text('name', 'Name')->sortable()->searchable(),
                ...($sub ? [Column::text('parent.name', 'Marketplace category')->searchable()] : []),
                Column::text('business_type_label', 'Business type'),
                Column::number('sort_order', 'Sort')->sortable()->notExportable(),
                Column::boolean('is_active', 'Active')->sortable()->notExportable(),
                // Export only. The import reads the sort order and active columns by these
                // headings, so an exported file imports back; it makes its own slugs.
                ...($sub ? [Column::text('parent.slug', FieldLabel::for('parent_slug'))->exportOnly()] : []),
                Column::text('slug', 'Slug')->exportOnly(),
                Column::text('sort_order', 'Sort order')->exportOnly(),
                Column::boolean('is_active', 'Is active')->exportOnly(),
                Column::date('created_at', 'Created')->sortable(),
                // Import ignores an image path: files are uploaded per category.
                ...($sub ? [] : [Column::text('image_path', 'Image path')->exportOnly()]),
            ])
            ->filters([
                ...($sub ? [Filter::select('parent_id', 'Marketplace category', $catalog->rootCategoryOptions())->searchable('category')] : []),
                // A subcategory stores no business type of its own: it has its marketplace category's.
                Filter::select('business_type', 'Business type', $catalog->businessTypeOptions())
                    ->on($sub ? 'parent.business_type' : 'business_type'),
                Filter::boolean('is_active', 'Active'),
            ])
            ->rowActions([
                RowAction::edit(),
                RowAction::delete()->confirm(
                    "Delete this {$noun}?",
                    $sub ? 'Deletion is refused while it has products or attributes.'
                        : 'Deletion is refused while it has subcategories, sellers or products.',
                    'Delete',
                ),
            ])
            ->defaultSort('name')
            ->searchPlaceholder('Name…')
            ->emptyMessage('No '.($sub ? 'subcategories' : 'categories').' yet. Create one, or import a file.')
            ->createButton("New {$noun}", 'admin.'.$this->level->routeName('create'))
            ->exportAs($sub ? 'subcategories' : 'categories');

        return $this->withImport($config);
    }

    protected function handleRowAction(string $key, int $id): void
    {
        // Looked up inside this list's own level, so a row of the other list is not reachable.
        $category = $this->tableQuery()->find($id);

        if ($category === null) {
            session()->flash('error', "That {$this->level->noun()} no longer exists.");

            return;
        }

        if ($key === 'edit') {
            $this->redirectRoute('admin.'.$this->level->routeName('edit'), ['id' => $id], navigate: true);

            return;
        }

        if ($key !== 'delete') {
            return;
        }

        try {
            app(DeleteCategoryAction::class)->handle($category);
            session()->flash('success', "\"{$category->name}\" was deleted.");
        } catch (DeleteBlockedException $e) {
            session()->flash('error', $e->getMessage());
        }
    }
}
