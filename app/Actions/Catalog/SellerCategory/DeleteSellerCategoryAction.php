<?php

declare(strict_types=1);

namespace App\Actions\Catalog\SellerCategory;

use App\Exceptions\SellerCategoryBlockedException;
use App\Models\SellerCategory;
use App\Repositories\Contracts\SellerCategoryRepositoryContract;

/**
 * Removes a store category nothing is filed under. While any item uses it the
 * delete is refused — deactivate it instead — so no item loses its category.
 * The caller has already scoped the row to the signed-in store.
 */
final class DeleteSellerCategoryAction
{
    public function __construct(private readonly SellerCategoryRepositoryContract $categories) {}

    public function handle(SellerCategory $category): void
    {
        if ($this->categories->hasItems($category)) {
            throw new SellerCategoryBlockedException(
                "\"{$category->name}\" still has items. Move them to another category, or deactivate it instead.",
            );
        }

        $category->delete();
    }
}
