<?php

declare(strict_types=1);

namespace Modules\Admin\Category\Livewire;

use App\Actions\Catalog\CreateCategoryAction;
use App\Actions\Catalog\Data\CategoryData;
use App\Actions\Catalog\DeleteCategoryAction;
use App\Exceptions\DeleteBlockedException;
use App\Livewire\Crud\Concerns\WithCrudImport;
use App\Livewire\Crud\Config\Column;
use App\Livewire\Crud\Config\Filter;
use App\Livewire\Crud\Config\RowAction;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\DataTable;
use App\Models\Category;
use App\Models\SuperCategory;
use App\Repositories\Contracts\CatalogRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;

/**
 * Menu 2 — marketplace categories and their subcategories, with import and
 * export. One flat, server-side paginated list: the Parent column is empty for
 * a marketplace category, and the Parent filter shows one category's
 * subcategories.
 */
#[Layout('cuba.layouts.master')]
class CategoryList extends DataTable
{
    use WithCrudImport;

    protected function tableQuery(): Builder
    {
        return app(CatalogRepositoryContract::class)->categoryQuery();
    }

    protected function tableConfig(): TableConfig
    {
        $catalog = app(CatalogRepositoryContract::class);

        return TableConfig::make('Categories')
            ->columns([
                Column::view('image_thumb', 'Image', 'admin::category.image-cell')->notExportable(),
                Column::text('name', 'Name')->sortable()->searchable(),
                Column::text('parent.name', 'Parent category')->searchable(),
                Column::text('superCategory.name', 'Super category')->searchable(),
                Column::number('sort_order', 'Sort')->sortable(),
                Column::boolean('is_active', 'Active')->sortable(),
                Column::date('created_at', 'Created')->sortable(),
                // Export only. Import ignores an image path: files are uploaded per category.
                Column::text('image_path', 'Image path')->exportOnly(),
            ])
            ->filters([
                Filter::select('parent_id', 'Parent category', $catalog->rootCategoryOptions()),
                Filter::select('super_category_id', 'Super category', $catalog->superCategoryOptions()),
                Filter::boolean('is_active', 'Active'),
            ])
            ->rowActions([
                RowAction::edit(),
                RowAction::delete()->confirm(
                    'Delete this category?',
                    'Deletion is refused while it has subcategories, sellers or products.',
                    'Delete',
                ),
            ])
            ->defaultSort('name')
            ->searchPlaceholder('Name…')
            ->emptyMessage('No categories yet. Create one, or import a file.')
            ->createButton('New category or subcategory', 'admin.category.create')
            ->exportAs('categories')
            ->importable(['super_category_slug', 'parent_slug', 'name', 'slug', 'sort_order', 'is_active'])
            ->importSample(
                ['super_category_slug' => 'product', 'parent_slug' => '', 'name' => 'Fruits & Vegetables', 'slug' => 'fruits-vegetables', 'sort_order' => '1', 'is_active' => 'yes'],
                ['super_category_slug' => 'product', 'parent_slug' => 'fruits-vegetables', 'name' => 'Fresh Fruits', 'slug' => 'fresh-fruits', 'sort_order' => '2', 'is_active' => 'yes'],
            )
            ->importNotes([
                'super_category_slug' => 'Slug of a super category in this marketplace (e.g. product, services, both).',
                'parent_slug' => 'Blank for a marketplace category, or the slug of a marketplace category in the same super category (earlier rows count). Subcategories cannot have subcategories.',
            ]);
    }

    protected function handleRowAction(string $key, int $id): void
    {
        $category = app(CatalogRepositoryContract::class)->findCategory($id);

        if ($category === null) {
            session()->flash('error', 'That category no longer exists.');

            return;
        }

        if ($key === 'edit') {
            $this->redirectRoute('admin.category.edit', ['id' => $id], navigate: true);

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

    protected function importRules(): array
    {
        return [
            'super_category_slug' => ['required', 'string', 'exists:super_categories,slug'],
            'parent_slug' => ['nullable', 'string', 'max:140'],
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', 'alpha_dash'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'in:0,1,yes,no,true,false,Yes,No,TRUE,FALSE'],
        ];
    }

    protected function importMessages(): array
    {
        return [
            'super_category_slug.required' => 'Every row needs a super_category_slug.',
            'super_category_slug.exists' => 'No super category has this slug. Create the vertical first.',
            'name.required' => 'Every row needs a name.',
            'slug.alpha_dash' => 'A slug may hold only letters, numbers and hyphens.',
            'sort_order.integer' => 'The sort order must be a whole number.',
        ];
    }

    /** @param  list<array<string, mixed>>  $rows */
    protected function persistImportRows(array $rows): int
    {
        $action = app(CreateCategoryAction::class);
        $written = 0;

        foreach ($rows as $row) {
            $superCategoryId = (int) SuperCategory::query()
                ->where('slug', $row['super_category_slug'])
                ->value('id');

            $action->handle(CategoryData::fromArray([
                'super_category_id' => $superCategoryId,
                'parent_id' => $this->resolveParentId($row['parent_slug'] ?? null, $superCategoryId),
                'name' => $row['name'],
                'slug' => $row['slug'] ?? '',
                'sort_order' => $row['sort_order'] ?? 0,
                'is_active' => $this->truthy($row['is_active'] ?? '1'),
            ]));

            $written++;
        }

        return $written;
    }

    /** A parent is named by slug in the file, and must be a marketplace category of the same vertical. */
    private function resolveParentId(?string $parentSlug, int $superCategoryId): ?int
    {
        $parentSlug = trim((string) $parentSlug);

        if ($parentSlug === '') {
            return null;
        }

        $id = Category::query()
            ->roots()
            ->where('slug', $parentSlug)
            ->inVertical($superCategoryId)
            ->value('id');

        if ($id === null) {
            throw new \InvalidArgumentException("No marketplace category has the slug \"{$parentSlug}\" in that super category.");
        }

        return (int) $id;
    }

    private function truthy(mixed $value): bool
    {
        return in_array(strtolower(trim((string) $value)), ['1', 'yes', 'true'], true);
    }
}
