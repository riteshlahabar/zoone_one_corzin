<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Catalog\Concerns\GuardsCategoryLevels;
use App\Actions\Catalog\Concerns\SuffixesSlug;
use App\Actions\Catalog\Data\CategoryData;
use App\Models\Category;
use App\Repositories\Contracts\CatalogRepositoryContract;

/**
 * Create a marketplace category (no parent) or a subcategory (parent = a
 * marketplace category). Two levels only; a subcategory takes its parent's
 * super-category. Names are unique per level (GuardsCategoryLevels).
 */
final class CreateCategoryAction
{
    use GuardsCategoryLevels;
    use SuffixesSlug;

    public function __construct(private readonly CatalogRepositoryContract $catalog) {}

    public function handle(CategoryData $data): Category
    {
        $data = $this->placed($data);
        $this->assertNameFree($data);

        $slug = $this->freeSlug(
            $data->slug,
            fn (string $s): bool => $this->catalog->categorySlugExists($s, $data->superCategoryId),
        );

        return Category::query()->create([...$data->toAttributes(), 'slug' => $slug]);
    }
}
