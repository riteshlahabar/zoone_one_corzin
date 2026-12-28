<?php

declare(strict_types=1);

namespace Modules\Customer\Engagement\Support;

use App\Enums\ItemKind;
use App\Models\Item;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Repositories\Contracts\ServiceRepositoryContract;

/**
 * What a customer may save to their wishlist: a product or food item whose
 * page opens, or a service customers can book. A draft, a withdrawn or
 * switched-off service, a service package and anything of a store that is not
 * trading are not found, so a posted id proves nothing by itself.
 */
final readonly class SavableItems
{
    public function __construct(
        private ItemRepositoryContract $items,
        private ServiceRepositoryContract $services,
    ) {}

    public function find(int $id): ?Item
    {
        $item = $this->items->findForItemPage($id);

        return $item?->kind === ItemKind::Service ? $this->services->findPublicService($id) : $item;
    }
}
