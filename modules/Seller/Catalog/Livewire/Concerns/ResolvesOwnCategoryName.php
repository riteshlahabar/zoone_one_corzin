<?php

declare(strict_types=1);

namespace Modules\Seller\Catalog\Livewire\Concerns;

use App\Enums\ItemKind;
use App\Repositories\Contracts\SellerCategoryRepositoryContract;
use RuntimeException;

/**
 * The `category` cell of the item and service imports: the name of one of
 * this store's own active categories of the row's kind. Looked up with the
 * signed-in store's id, so another store's category cannot be named.
 */
trait ResolvesOwnCategoryName
{
    private function sellerCategoryIdForName(string $name, ItemKind $kind): int
    {
        $category = app(SellerCategoryRepositoryContract::class)
            ->findByName((int) $this->store()->id, $kind, $name);
        $noun = strtolower($kind->label()).' categor';

        if ($category === null) {
            throw new RuntimeException("\"{$name}\" is not one of your {$noun}ies. Create it first.");
        }

        if (! $category->is_active) {
            throw new RuntimeException("Your {$noun}y \"{$name}\" is inactive. Activate it first.");
        }

        return (int) $category->id;
    }

    /** For the sample file: one of this store's own categories, else a clear example. */
    private function sampleCategoryName(ItemKind $kind, string $example): string
    {
        $names = app(SellerCategoryRepositoryContract::class)->options((int) $this->store()->id, $kind);

        return (string) (reset($names) ?: $example);
    }
}
