<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Actions\Catalog\Data\SellerCategoryData;
use App\Actions\Catalog\SellerCategory\SaveSellerCategoryAction;
use App\Enums\ItemKind;
use App\Exceptions\SellerCategoryBlockedException;
use App\Livewire\Crud\Concerns\WithCrudImport;
use App\Repositories\Contracts\SellerCategoryRepositoryContract;
use RuntimeException;

/**
 * Import for the store's own product / service categories. No seller column:
 * every row is written to the signed-in store, as the screen's kind. A row
 * whose name already exists updates that category. linked_category names one
 * of the store's own registered marketplace categories, matched by name.
 * The header matches the export, so a downloaded file can go back in.
 */
trait ImportsOwnCategories
{
    use WithCrudImport;

    public const IMPORT_COLUMNS = ['name', 'linked_category', 'active', 'sort_order'];

    protected function importRules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:50'],
            'linked_category' => ['required', 'string', 'max:150'],
            'active' => ['nullable', 'in:0,1,yes,no,true,false,Yes,No,TRUE,FALSE'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    protected function importMessages(): array
    {
        return [
            'name.required' => 'Every row needs a category name.',
            'name.min' => 'A category name must be at least 2 characters.',
            'name.max' => 'A category name cannot exceed 50 characters.',
            'linked_category.required' => 'Every row needs the linked marketplace category, by name.',
            'active.in' => 'active must be Yes or No.',
            'sort_order.integer' => 'sort_order must be a whole number, such as 0 or 5.',
            'sort_order.min' => 'sort_order cannot be negative.',
            'sort_order.max' => 'sort_order cannot exceed 65535.',
        ];
    }

    /**
     * "Download sample": two categories linked to this store's registered
     * marketplace categories when it has them, else a clear example name.
     *
     * @return list<array<string, string>>
     */
    private function ownCategorySample(): array
    {
        $linkable = array_values(app(SellerCategoryRepositoryContract::class)
            ->linkableCategoryOptions((int) $this->store()->id, $this->kind()));
        $first = (string) ($linkable[0] ?? 'Fruits');
        $products = $this->kind() === ItemKind::Product;

        return [
            ['name' => $products ? 'Seasonal Fruits' : 'Deep Cleaning', 'linked_category' => $first, 'active' => 'yes', 'sort_order' => '1'],
            ['name' => $products ? 'Daily Essentials' : 'Quick Repairs', 'linked_category' => (string) ($linkable[1] ?? $first), 'active' => 'yes', 'sort_order' => '2'],
        ];
    }

    /** @var array<string, string> */
    private const SAMPLE_NOTES = [
        'name' => 'Your category name. An existing name updates that category.',
        'linked_category' => 'Name of one of the marketplace categories your store is registered for.',
    ];

    /** @param  list<array<string, mixed>>  $rows */
    protected function persistImportRows(array $rows): int
    {
        $repo = app(SellerCategoryRepositoryContract::class);
        $save = app(SaveSellerCategoryAction::class);
        $store = $this->store();
        $linkable = array_change_key_case(
            array_flip($repo->linkableCategoryOptions((int) $store->id, $this->kind())),
        );

        foreach ($rows as $index => $row) {
            $categoryId = $linkable[strtolower(trim((string) $row['linked_category']))] ?? null;

            try {
                if ($categoryId === null) {
                    throw new SellerCategoryBlockedException(
                        "\"{$row['linked_category']}\" is not one of your registered marketplace categories.",
                    );
                }

                $save->handle($store, $this->kind(), SellerCategoryData::fromArray([
                    'name' => $row['name'],
                    'category_id' => $categoryId,
                    'sort_order' => $row['sort_order'] ?? 0,
                    'is_active' => $row['active'] ?? '',
                ]), $repo->findByName((int) $store->id, $this->kind(), (string) $row['name']));
            } catch (SellerCategoryBlockedException $e) {
                // +2: the header is line 1, and spreadsheet users count from 1.
                throw new RuntimeException('Row '.($index + 2).' — '.$e->getMessage(), 0, $e);
            }
        }

        return count($rows);
    }
}
