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

    private const LEGACY_ICON = 'widget';

    public function __construct(private readonly CatalogRepositoryContract $catalog) {}

    public function handle(SuperCategoryData $data): SuperCategory
    {
        $slug = $this->freeSlug($data->slug, fn (string $s): bool => $this->catalog->superCategorySlugExists($s));

        // `icon` is a legacy NOT NULL column no screen reads any more; it gets
        // a fixed sprite id so the row stays valid. The image replaces it.
        return SuperCategory::query()->create([
            ...$data->toAttributes(),
            'slug' => $slug,
            'icon' => self::LEGACY_ICON,
        ]);
    }
}
