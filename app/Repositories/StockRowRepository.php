<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\ItemKind;
use App\Enums\ProductType;
use App\Models\Item;
use App\Repositories\Contracts\StockRowRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

final class StockRowRepository implements StockRowRepositoryContract
{
    public function lock(int $id, int $sellerId): ?Item
    {
        return Item::query()
            ->with('parent')
            ->forSeller($sellerId)
            ->whereKey($id)
            ->lockForUpdate()
            ->first();
    }

    public function idBySku(string $sku, int $sellerId): ?int
    {
        $sku = mb_strtolower(trim($sku));

        if ($sku === '') {
            return null;
        }

        $id = Item::query()
            ->forSeller($sellerId)
            // Case-insensitive on every database, as ItemRepository::skuTaken() reads it.
            ->whereRaw('LOWER(sku) = ?', [$sku])
            ->value('id');

        return $id === null ? null : (int) $id;
    }

    public function ofProducts(int $sellerId, Builder $products): Builder
    {
        $productIds = (clone $products)->reorder()->select('items.id');

        return Item::query()
            ->withCount('variants')
            ->forSeller($sellerId)
            ->where('kind', ItemKind::Product->value)
            ->where(fn (Builder $q) => $q
                ->where(fn (Builder $own) => $own
                    ->whereIn('id', $productIds)
                    ->where('product_type', '!=', ProductType::Variable->value))
                ->orWhereIn('parent_item_id', clone $productIds))
            // A variation carries its product's name, so this keeps a product's rows together.
            ->orderBy('name')
            // Fixed expressions, no input: the product's own row, then its variations.
            ->orderByRaw('coalesce(parent_item_id, id)')
            ->orderByRaw('case when parent_item_id is null then 0 else 1 end')
            ->orderBy('selling_price')
            ->orderBy('id');
    }
}
