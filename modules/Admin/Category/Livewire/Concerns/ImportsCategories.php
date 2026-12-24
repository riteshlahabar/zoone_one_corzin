<?php

declare(strict_types=1);

namespace Modules\Admin\Category\Livewire\Concerns;

use App\Actions\Catalog\CreateCategoryAction;
use App\Actions\Catalog\Data\CategoryData;
use App\Livewire\Crud\Concerns\WithCrudImport;
use App\Livewire\Crud\Config\TableConfig;
use App\Livewire\Crud\Import\ImportSheet;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Support\FieldLabel;
use InvalidArgumentException;

/**
 * Import for both category lists. Each list has its own columns and sample:
 * marketplace categories give a business type, subcategories give the name of
 * their marketplace category. The web address is always made from the name.
 *
 * A file may hold subcategories by mistake: an older file with both levels, or
 * a subcategory export chosen on the wrong list. The Marketplace Categories
 * import never saves such a row as a marketplace category: with the name of its
 * marketplace category it is saved as a subcategory, without it it is refused.
 */
trait ImportsCategories
{
    use WithCrudImport {
        writeImport as private writeEveryRow;
    }

    private function withImport(TableConfig $config): TableConfig
    {
        if ($this->level->isSubcategory()) {
            return $config
                // "subcategory" is optional to the reader only because a file may head it "Name": see writeImport().
                ->importable(['marketplace_category', 'subcategory', 'sort_order', 'is_active'], optional: ['subcategory', 'name'])
                ->importSample(fn (): array => $this->subcategorySample())
                ->importNotes(['marketplace_category' => 'The name of the marketplace category this subcategory belongs to. It must already exist.']);
        }

        return $config
            ->importable(['business_type', 'name', 'sort_order', 'is_active'], optional: ['marketplace_category', 'parent_slug'])
            ->importSample(
                ['business_type' => 'product', 'name' => 'Fruits & Vegetables', 'sort_order' => '1', 'is_active' => 'yes'],
                ['business_type' => 'service', 'name' => 'Home Services', 'sort_order' => '2', 'is_active' => 'yes'],
            )
            ->importNotes(['business_type' => 'product, food or service. Its subcategories inherit it.']);
    }

    /** Names a marketplace category that exists, so the sample imports as it is. @return list<array<string, string>> */
    private function subcategorySample(): array
    {
        $category = (string) (app(CatalogRepositoryContract::class)->marketplaceCategoryQuery()->orderBy('id')->value('name') ?? 'Fruits & Vegetables');

        return [
            ['marketplace_category' => $category, 'subcategory' => 'Sample Subcategory One', 'sort_order' => '1', 'is_active' => 'yes'],
            ['marketplace_category' => $category, 'subcategory' => 'Sample Subcategory Two', 'sort_order' => '2', 'is_active' => 'yes'],
        ];
    }

    protected function importRules(): array
    {
        $rest = [
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'in:0,1,yes,no,true,false,Yes,No,TRUE,FALSE'],
        ];

        if ($this->level->isSubcategory()) {
            return [
                'marketplace_category' => ['required', 'string', 'max:120'],
                'subcategory' => ['required', 'string', 'max:120'],
                ...$rest,
            ];
        }

        return [
            // Not asked of a subcategory's row.
            'business_type' => ['exclude_unless:marketplace_category,,null', 'exclude_unless:parent_slug,,null', 'required', 'in:product,food,service,Product,Food,Service'],
            'marketplace_category' => ['nullable', 'string', 'max:120'],
            // Never used to find a category; it only tells that the row is a subcategory.
            'parent_slug' => ['prohibited_if:marketplace_category,,null'],
            'name' => ['required', 'string', 'max:120'],
            ...$rest,
        ];
    }

    protected function importMessages(): array
    {
        return [
            'marketplace_category.required' => 'Give the name of the marketplace category this subcategory belongs to.',
            'marketplace_category.max' => 'A marketplace category name is 120 characters or fewer.',
            'parent_slug.prohibited_if' => 'This row is a subcategory. Import it on the Subcategories page, with the name of its marketplace category.',
            'business_type.required' => 'Every marketplace category needs a business type: product, food or service.',
            'business_type.in' => 'The business type must be product, food or service.',
            'name.required' => 'Every row needs a name.',
            'subcategory.required' => 'Every row needs a subcategory name.',
            'subcategory.max' => 'A subcategory name is 120 characters or fewer.',
            'sort_order.integer' => 'The sort order must be a whole number.',
        ];
    }

    /** The subcategory export and older files head the "Subcategory" column "Name"; it is read as that column. */
    protected function writeImport(ImportSheet $sheet): void
    {
        if (! $this->level->isSubcategory()) {
            $this->writeEveryRow($sheet);

            return;
        }

        // The reader heads every column it found in its own words.
        if (array_intersect([FieldLabel::for('subcategory'), FieldLabel::for('name')], $sheet->header) === []) {
            $this->refuseImport('The file is missing a "'.FieldLabel::for('subcategory').'" column.');

            return;
        }

        $this->writeEveryRow(new ImportSheet($sheet->header, array_map(fn (array $row): array => [...$row, 'values' => [
            'marketplace_category' => $row['values']['marketplace_category'],
            'subcategory' => $row['values']['subcategory'] ?? $row['values']['name'],
            'sort_order' => $row['values']['sort_order'],
            'is_active' => $row['values']['is_active'],
        ]], $sheet->rows)));
    }

    /** @param  list<array<string, mixed>>  $rows */
    protected function persistImportRows(array $rows): int
    {
        $action = app(CreateCategoryAction::class);

        foreach ($rows as $row) {
            $action->handle(CategoryData::fromArray([
                'business_type' => strtolower((string) ($row['business_type'] ?? '')),
                'parent_id' => $this->marketplaceCategoryId($row['marketplace_category'] ?? null),
                'name' => $row['subcategory'] ?? $row['name'],
                'sort_order' => $row['sort_order'] ?? 0,
                'is_active' => $this->truthy($row['is_active'] ?? '1'),
            ]));
        }

        return count($rows);
    }

    private function marketplaceCategoryId(?string $name): ?int
    {
        $name = trim((string) $name);

        if ($name === '') {
            return null;
        }

        return app(CatalogRepositoryContract::class)->marketplaceCategoryIdByName($name)
            ?? throw new InvalidArgumentException("No marketplace category is named \"{$name}\".");
    }

    private function truthy(mixed $value): bool
    {
        return in_array(strtolower(trim((string) $value)), ['1', 'yes', 'true'], true);
    }
}
