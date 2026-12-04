<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Catalog\Data\CategoryData;
use App\Models\Category;
use InvalidArgumentException;

final class CreateCategoryAction
{
    public function handle(CategoryData $data): Category
    {
        $this->assertParentInSameVertical($data);

        return Category::query()->create($data->toAttributes());
    }

    /** A category tree never spans verticals, so the parent must share the vertical. */
    private function assertParentInSameVertical(CategoryData $data): void
    {
        if ($data->parentId === null) {
            return;
        }

        $parent = Category::query()->findOrFail($data->parentId);

        if ((int) $parent->super_category_id !== $data->superCategoryId) {
            throw new InvalidArgumentException(
                'The parent category belongs to a different super category.'
            );
        }
    }
}
