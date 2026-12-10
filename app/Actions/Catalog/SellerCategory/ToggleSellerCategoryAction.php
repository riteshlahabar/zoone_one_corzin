<?php

declare(strict_types=1);

namespace App\Actions\Catalog\SellerCategory;

use App\Models\SellerCategory;

/**
 * Activates or deactivates a store category. An inactive one is no longer
 * offered on the item forms; items already filed under it keep it. The
 * caller has already scoped the row to the signed-in store.
 */
final class ToggleSellerCategoryAction
{
    public function handle(SellerCategory $category): SellerCategory
    {
        $category->update(['is_active' => ! $category->is_active]);

        return $category->refresh();
    }
}
