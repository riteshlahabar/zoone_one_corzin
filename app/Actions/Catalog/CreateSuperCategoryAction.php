<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Catalog\Data\SuperCategoryData;
use App\Models\SuperCategory;

final class CreateSuperCategoryAction
{
    public function handle(SuperCategoryData $data): SuperCategory
    {
        return SuperCategory::query()->create($data->toAttributes());
    }
}
