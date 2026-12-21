<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Item;
use App\Repositories\Contracts\ItemVariantRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

final class ItemVariantRepository implements ItemVariantRepositoryContract
{
    public function withVariantsForExport(int $sellerId, Builder $products): Builder
    {
        $productIds = (clone $products)->reorder()->select('items.id');

        return Item::query()
            ->with(['category:id,name', 'parent:id,slug', 'variants', 'changeRequest:id,item_id,status,reason'])
            ->forSeller($sellerId)
            ->where(fn (Builder $q) => $q
                ->whereIn('id', $productIds)
                ->orWhereIn('parent_item_id', (clone $productIds)))
            // Fixed expressions, no input: group each product with its variants.
            ->orderByRaw('coalesce(parent_item_id, id)')
            ->orderByRaw('case when parent_item_id is null then 0 else 1 end')
            ->orderBy('selling_price')
            ->orderBy('id');
    }

    public function findByLabel(Item $product, string $label): ?Item
    {
        return Item::query()
            ->where('parent_item_id', $product->id)
            ->whereRaw('lower(unit_label) = ?', [mb_strtolower(trim($label))])
            ->first();
    }
}
