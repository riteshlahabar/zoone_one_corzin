<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Exceptions\DeleteBlockedException;
use App\Models\Category;
use App\Repositories\Contracts\CatalogRepositoryContract;

/** Guarded delete. Children and stocking sellers block removal. */
final class DeleteCategoryAction
{
    public function __construct(private readonly CatalogRepositoryContract $catalog) {}

    /** @throws DeleteBlockedException */
    public function handle(Category $category): void
    {
        $references = $this->catalog->categoryReferences($category);

        if ($references !== []) {
            throw DeleteBlockedException::because('category', $references);
        }

        $category->delete();
    }
}
