<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\ItemKind;
use App\Models\Item;
use App\Repositories\Contracts\TableFoodMenuRepositoryContract;
use Illuminate\Support\Collection;

/**
 * A restaurant's dishes that can be ordered right now, as cart lines are: a
 * dish itself (unless it sells only through its options) and each of its
 * options (half, full …), each only while Item::isSellable() says so.
 */
final class TableFoodMenuRepository implements TableFoodMenuRepositoryContract
{
    public function forSeller(int $sellerId): Collection
    {
        return Item::query()->sellable()->standalone()->forSeller($sellerId)
            ->where('kind', ItemKind::Product->value)
            ->with('variants')
            ->orderBy('name')->orderBy('id')
            ->get()
            ->flatMap(fn (Item $dish): array => [
                ...($dish->isVariable() ? [] : [$dish]),
                ...$dish->variants->each(fn (Item $option) => $option->setRelation('parent', $dish))->all(),
            ])
            ->filter(fn (Item $row): bool => $row->isSellable())
            ->keyBy('id');
    }
}
