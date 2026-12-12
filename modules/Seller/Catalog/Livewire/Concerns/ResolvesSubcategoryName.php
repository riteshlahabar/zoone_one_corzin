<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Repositories\Contracts\CatalogRepositoryContract;
use RuntimeException;

/**
 * The `subcategory` cell of the item and service imports: the name of an
 * active admin subcategory of the signed-in store's own marketplace category.
 * Nothing outside that list can be named, whatever the file says.
 */
trait ResolvesSubcategoryName
{
    private function subcategoryIdForName(string $name): int
    {
        $wanted = mb_strtolower(trim($name));

        foreach ($this->ownSubcategories() as $id => $label) {
            // "Category › Subcategory" when the store sells in several categories.
            $short = mb_strtolower(trim((string) last(explode('›', $label))));

            if (mb_strtolower($label) === $wanted || $short === $wanted) {
                return (int) $id;
            }
        }

        throw new RuntimeException("\"{$name}\" is not a subcategory of your category. Ask ZooneOne to add it.");
    }

    /** For the sample file: one of the store's subcategories, else a clear example. */
    private function sampleSubcategoryName(string $example): string
    {
        $names = $this->ownSubcategories();

        return (string) (reset($names) ?: $example);
    }

    /** @return array<int, string> */
    private function ownSubcategories(): array
    {
        return app(CatalogRepositoryContract::class)->storeSubcategoryOptions($this->store());
    }
}
