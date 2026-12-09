<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Catalog\Concerns\SuffixesSlug;
use App\Actions\Catalog\Data\SuperCategoryData;
use App\Models\SuperCategory;
use App\Repositories\Contracts\CatalogRepositoryContract;

final class CreateSuperCategoryAction
{
    use SuffixesSlug;

    public function __construct(private readonly CatalogRepositoryContract $catalog) {}

    public function handle(SuperCategoryData $data): SuperCategory
    {
        $slug = $this->freeSlug($data->slug, fn (string $s): bool => $this->catalog->superCategorySlugExists($s));

        return SuperCategory::query()->create([...$data->toAttributes(), 'slug' => $slug]);
    }
}
