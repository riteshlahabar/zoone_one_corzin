<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Exceptions\DeleteBlockedException;
use App\Models\SuperCategory;
use App\Repositories\Contracts\CatalogRepositoryContract;

/**
 * Guarded delete. A vertical referenced by a category, seller or slab is never
 * removed, so live orders can never be orphaned.
 */
final class DeleteSuperCategoryAction
{
    public function __construct(private readonly CatalogRepositoryContract $catalog) {}

    /** @throws DeleteBlockedException */
    public function handle(SuperCategory $superCategory): void
    {
        $references = $this->catalog->superCategoryReferences($superCategory);

        if ($references !== []) {
            throw DeleteBlockedException::because('super category', $references);
        }

        $superCategory->delete();
    }
}
