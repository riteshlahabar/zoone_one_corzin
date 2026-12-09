<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Catalog\Concerns\SuffixesSlug;
use App\Actions\Catalog\Data\SuperCategoryData;
use App\Models\SuperCategory;
use App\Repositories\Contracts\CatalogRepositoryContract;

/** Behaviour columns are not touched; the slug follows the name only when it changes. */
final class UpdateSuperCategoryAction
{
    use SuffixesSlug;

    public function __construct(private readonly CatalogRepositoryContract $catalog) {}

    public function handle(SuperCategory $superCategory, SuperCategoryData $data): SuperCategory
    {
        $attributes = $data->toAttributes();

        if ($data->name !== $superCategory->name) {
            $id = (int) $superCategory->id;
            $attributes['slug'] = $this->freeSlug(
                $data->slug,
                fn (string $s): bool => $this->catalog->superCategorySlugExists($s, $id),
            );
        }

        $superCategory->update($attributes);

        return $superCategory->refresh();
    }
}
