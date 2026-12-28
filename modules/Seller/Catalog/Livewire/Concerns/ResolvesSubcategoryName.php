<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Models\Item;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Support\ItemFiling;
use RuntimeException;

/**
 * The `subcategory` cell of the item and service imports: the name of an
 * active admin subcategory of the signed-in store's own marketplace category,
 * or empty. Nothing outside that list can be named, whatever the file says.
 */
trait ResolvesSubcategoryName
{
    /**
     * What the row's item is filed under. An empty cell files a new item under
     * the store's main category and leaves an existing one where it is, as
     * every optional cell does.
     */
    private function categoryIdForCell(string $name, ?Item $existing): int
    {
        $wanted = mb_strtolower(trim($name));

        if ($wanted === '') {
            return $existing === null ? ItemFiling::categoryId($this->store(), null) : (int) $existing->category_id;
        }

        foreach ($this->ownSubcategories() as $id => $label) {
            // "Category › Subcategory" when the store sells in several categories.
            $short = mb_strtolower(trim((string) last(explode('›', $label))));

            if (mb_strtolower($label) === $wanted || $short === $wanted) {
                return (int) $id;
            }
        }

        throw new RuntimeException("\"{$name}\" is not a subcategory of your category. Leave the cell empty, or ask ZooneOne to add it.");
    }

    /** For the sample file: one of the store's subcategories, or empty when there is none to name. */
    private function sampleSubcategoryName(): string
    {
        $names = $this->ownSubcategories();

        return (string) (reset($names) ?: '');
    }

    /** @return array<int, string> */
    private function ownSubcategories(): array
    {
        return app(CatalogRepositoryContract::class)->storeSubcategoryOptions($this->store());
    }
}
