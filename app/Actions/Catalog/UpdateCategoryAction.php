<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Catalog\Data\CategoryData;
use App\Models\Category;
use App\Repositories\Contracts\CatalogRepositoryContract;
use InvalidArgumentException;

final class UpdateCategoryAction
{
    public function __construct(private readonly CatalogRepositoryContract $catalog) {}

    public function handle(Category $category, CategoryData $data): Category
    {
        $this->assertParentIsLegal($category, $data);

        $category->update($data->toAttributes());

        return $category->refresh();
    }

    /**
     * A node may not become its own parent or sit under one of its descendants,
     * and may not be re-parented into another vertical.
     */
    private function assertParentIsLegal(Category $category, CategoryData $data): void
    {
        if ($data->parentId === null) {
            return;
        }

        if ($data->parentId === (int) $category->id) {
            throw new InvalidArgumentException('A category cannot be its own parent.');
        }

        if (in_array($data->parentId, $this->catalog->descendantIds($category), true)) {
            throw new InvalidArgumentException(
                'That parent sits below this category, which would create a loop.'
            );
        }

        $parent = Category::query()->findOrFail($data->parentId);

        if ((int) $parent->super_category_id !== $data->superCategoryId) {
            throw new InvalidArgumentException(
                'The parent category belongs to a different super category.'
            );
        }
    }
}
