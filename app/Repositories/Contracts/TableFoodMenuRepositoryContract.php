<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Item;
use Illuminate\Support\Collection;

/** The dishes a customer can order with a table: one row per option they can buy now. */
interface TableFoodMenuRepositoryContract
{
    /** @return Collection<int, Item> keyed by item id, by name */
    public function forSeller(int $sellerId): Collection;
}
