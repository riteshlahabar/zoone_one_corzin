<?php

declare(strict_types=1);

namespace Modules\Admin\Category\Livewire\Concerns;

use App\Actions\Catalog\CreateCategoryAction;
use App\Actions\Catalog\Data\CategoryData;
use App\Livewire\Crud\Concerns\WithCrudImport;
use App\Livewire\Crud\Config\TableConfig;
use App\Repositories\Contracts\CatalogRepositoryContract;
use InvalidArgumentException;

/**
 * Import for both category lists. Each list has its own columns and sample:
 * marketplace categories give a business type, subcategories give the slug of
 * their marketplace category (`parent_slug`).
 *
 * A file from before the lists were split holds both levels. The Marketplace
 * Categories import still takes it: a row with a filled `parent_slug` is saved
 * as a subcategory, never as a marketplace category.
 */
trait ImportsCategories
{
    use WithCrudImport;

    private function withImport(TableConfig $config): TableConfig
    {
        if ($this->level->isSubcategory()) {
            return $config
                ->importable(['parent_slug', 'name', 'slug', 'sort_order', 'is_active'])
                ->importSample(fn (): array => $this->subcategorySample())
                ->importNotes(['parent_slug' => 'The slug of the marketplace category this subcategory belongs to. It must already exist.']);
        }

        return $config
            ->importable(['business_type', 'name', 'slug', 'sort_order', 'is_active'], optional: ['parent_slug'])
            ->importSample(
                ['business_type' => 'product', 'name' => 'Fruits & Vegetables', 'slug' => 'fruits-vegetables', 'sort_order' => '1', 'is_active' => 'yes'],
                ['business_type' => 'service', 'name' => 'Home Services', 'slug' => 'home-services', 'sort_order' => '2', 'is_active' => 'yes'],
            )
            ->importNotes(['business_type' => 'product, food or service. Its subcategories inherit it.']);
    }

    /** Names a marketplace category that exists, so the sample imports as it is. @return list<array<string, string>> */
    private function subcategorySample(): array
    {
        $slug = (string) (app(CatalogRepositoryContract::class)->marketplaceCategoryQuery()->orderBy('id')->value('slug') ?? 'fruits-vegetables');

        return [
            ['parent_slug' => $slug, 'name' => 'Sample Subcategory One', 'slug' => 'sample-subcategory-one', 'sort_order' => '1', 'is_active' => 'yes'],
            ['parent_slug' => $slug, 'name' => 'Sample Subcategory Two', 'slug' => 'sample-subcategory-two', 'sort_order' => '2', 'is_active' => 'yes'],
        ];
    }

    protected function importRules(): array
    {
        return [
            ...($this->level->isSubcategory()
                ? ['parent_slug' => ['required', 'string', 'max:140']]
                : [
                    // Not asked of an older file's subcategory row (a filled parent_slug).
                    'business_type' => ['exclude_unless:parent_slug,,null', 'required', 'in:product,food,service,Product,Food,Service'],
                    'parent_slug' => ['nullable', 'string', 'max:140'],
                ]),
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', 'alpha_dash'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'in:0,1,yes,no,true,false,Yes,No,TRUE,FALSE'],
        ];
    }

    protected function importMessages(): array
    {
        return [
            'parent_slug.required' => 'Give the slug of the marketplace category this subcategory belongs to.',
            'parent_slug.max' => 'A marketplace category slug is 140 characters or fewer.',
            'business_type.required' => 'Every marketplace category needs a business type: product, food or service.',
            'business_type.in' => 'The business type must be product, food or service.',
            'name.required' => 'Every row needs a name.',
            'slug.alpha_dash' => 'A slug may hold only letters, numbers and hyphens.',
            'sort_order.integer' => 'The sort order must be a whole number.',
        ];
    }

    /** @param  list<array<string, mixed>>  $rows */
    protected function persistImportRows(array $rows): int
    {
        $action = app(CreateCategoryAction::class);

        foreach ($rows as $row) {
            $action->handle(CategoryData::fromArray([
                'business_type' => strtolower((string) ($row['business_type'] ?? '')),
                'parent_id' => $this->marketplaceCategoryId($row['parent_slug'] ?? null),
                'name' => $row['name'],
                'slug' => $row['slug'] ?? '',
                'sort_order' => $row['sort_order'] ?? 0,
                'is_active' => $this->truthy($row['is_active'] ?? '1'),
            ]));
        }

        return count($rows);
    }

    private function marketplaceCategoryId(?string $slug): ?int
    {
        $slug = trim((string) $slug);

        if ($slug === '') {
            return null;
        }

        return app(CatalogRepositoryContract::class)->marketplaceCategoryIdBySlug($slug)
            ?? throw new InvalidArgumentException("No marketplace category has the slug \"{$slug}\".");
    }

    private function truthy(mixed $value): bool
    {
        return in_array(strtolower(trim((string) $value)), ['1', 'yes', 'true'], true);
    }
}
