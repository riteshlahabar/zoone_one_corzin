<?php

declare(strict_types=1);

namespace Modules\Admin\Category\Livewire\Concerns;

use App\Actions\Catalog\CreateCategoryAction;
use App\Actions\Catalog\Data\CategoryData;
use App\Enums\BusinessType;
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
 * A subcategory export chosen on the wrong list is safe: the Marketplace
 * Categories import saves a row that names its marketplace category as a
 * subcategory, never as a marketplace category.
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
                ->importable(['marketplace_category', 'subcategory', 'is_active'], optional: ['subcategory', 'name'])
                ->importSample(fn (): array => $this->subcategorySample())
                ->importNotes(['marketplace_category' => 'The name of the marketplace category this subcategory belongs to. It must already exist.']);
        }

        return $config
            ->importable(['business_type', 'name', 'is_active'], optional: ['marketplace_category'])
            ->importSample(
                ['business_type' => 'product', 'name' => 'Fruits & Vegetables', 'is_active' => 'yes'],
                ['business_type' => 'service', 'name' => 'Home Services', 'is_active' => 'yes'],
            )
            ->importNotes(['business_type' => mb_strtolower(BusinessType::choices()).'.']);
    }

    /** Names a marketplace category that exists, so the sample imports as it is. @return list<array<string, string>> */
    private function subcategorySample(): array
    {
        $category = (string) (app(CatalogRepositoryContract::class)->marketplaceCategoryQuery()->orderBy('id')->value('name') ?? 'Fruits & Vegetables');

        return [
            ['marketplace_category' => $category, 'subcategory' => 'Sample Subcategory One', 'is_active' => 'yes'],
            ['marketplace_category' => $category, 'subcategory' => 'Sample Subcategory Two', 'is_active' => 'yes'],
        ];
    }

    protected function importRules(): array
    {
        $active = ['is_active' => ['nullable', 'in:0,1,yes,no,true,false,Yes,No,TRUE,FALSE']];

        if ($this->level->isSubcategory()) {
            return [
                'marketplace_category' => ['required', 'string', 'max:120'],
                'subcategory' => ['required', 'string', 'max:120'],
                ...$active,
            ];
        }

        return [
            // Not asked of a subcategory's row.
            'business_type' => ['exclude_unless:marketplace_category,,null', 'required', 'in:'.implode(',', $this->typeInputs())],
            'marketplace_category' => ['nullable', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:120'],
            ...$active,
        ];
    }

    /** @return list<string> how a file may write a business type */
    private function typeInputs(): array
    {
        return [...BusinessType::values(), ...BusinessType::options(), ...array_map(mb_strtolower(...), BusinessType::options())];
    }

    protected function importMessages(): array
    {
        return [
            'marketplace_category.required' => 'Give the name of the marketplace category this subcategory belongs to.',
            'marketplace_category.max' => 'A marketplace category name is 120 characters or fewer.',
            'business_type.required' => 'Every marketplace category needs a business type: '.mb_strtolower(BusinessType::choices()).'.',
            'business_type.in' => 'The business type must be '.mb_strtolower(BusinessType::choices()).'.',
            'name.required' => 'Every row needs a name.',
            'subcategory.required' => 'Every row needs a subcategory name.',
            'subcategory.max' => 'A subcategory name is 120 characters or fewer.',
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
            'is_active' => $row['values']['is_active'],
        ]], $sheet->rows)));
    }

    /** @param  list<array<string, mixed>>  $rows */
    protected function persistImportRows(array $rows): int
    {
        $action = app(CreateCategoryAction::class);

        foreach ($rows as $row) {
            $action->handle(CategoryData::fromArray([
                // "Petrol pump" is petrol_pump.
                'business_type' => str_replace(' ', '_', strtolower((string) ($row['business_type'] ?? ''))),
                'parent_id' => $this->marketplaceCategoryId($row['marketplace_category'] ?? null),
                'name' => $row['subcategory'] ?? $row['name'],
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
