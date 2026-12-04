<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Catalog\Data\SuperCategoryData;
use App\Models\SuperCategory;

final class UpdateSuperCategoryAction
{
    public function handle(SuperCategory $superCategory, SuperCategoryData $data): SuperCategory
    {
        $superCategory->update($data->toAttributes());

        return $superCategory->refresh();
    }
}
