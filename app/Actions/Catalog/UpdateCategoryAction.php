<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Catalog\Concerns\GuardsCategoryLevels;
use App\Actions\Catalog\Concerns\SuffixesSlug;
use App\Actions\Catalog\Data\CategoryData;
use App\Models\Category;
use App\Repositories\Contracts\CatalogRepositoryContract;

/**
 * Edit a marketplace category or subcategory without breaking what already
 * hangs off it:
 *  - a category with subcategories, sellers or products cannot itself
 *    become a subcategory;
 *  - a subcategory holding products keeps its parent;
 *  - a category with sellers, products or subcategories keeps its
 *    super-category.
 */
final class UpdateCategoryAction
{
    use GuardsCategoryLevels;
    use SuffixesSlug;

    public function __construct(private readonly CatalogRepositoryContract $catalog) {}

    public function handle(Category $category, CategoryData $data): Category
    {
        $data = $this->placed($data, $category);
        $this->assertMoveKeepsLinks($category, $data);
        $this->assertNameFree($data, (int) $category->id);

        $category->update([...$data->toAttributes(), 'slug' => $this->slugFor($category, $data)]);

        return $category->refresh();
    }

    private function slugFor(Category $category, CategoryData $data): string
    {
        $unchanged = $data->name === $category->name
            && $data->superCategoryId === (int) $category->super_category_id;

        if ($unchanged) {
            return (string) $category->slug;
        }

        $id = (int) $category->id;

        return $this->freeSlug(
            $data->slug,
            fn (string $s): bool => $this->catalog->categorySlugExists($s, $data->superCategoryId, $id),
        );
    }

    private function assertMoveKeepsLinks(Category $category, CategoryData $data): void
    {
        $parentChanged = $data->parentId !== ($category->parent_id === null ? null : (int) $category->parent_id);
        $verticalChanged = $data->superCategoryId !== (int) $category->super_category_id;

        if ($data->parentId !== null && $category->parent_id === null
            && ($category->children()->exists() || $category->sellers()->exists() || $category->items()->exists())) {
            $this->refuse(self::FIELD_PARENT, 'This category has subcategories, sellers or products, so it cannot become a subcategory itself.');
        }

        if ($parentChanged && $category->parent_id !== null && $category->items()->exists()) {
            $this->refuse(self::FIELD_PARENT, 'This subcategory has products, so it must stay under its current category.');
        }

        if ($verticalChanged && $data->parentId === null
            && ($category->sellers()->exists() || $category->items()->exists() || $category->children()->exists())) {
            $this->refuse(self::FIELD_VERTICAL, 'This category is in use by sellers, products or subcategories, so its super category cannot change.');
        }
    }
}
