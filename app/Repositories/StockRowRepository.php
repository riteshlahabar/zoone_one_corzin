<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\ItemKind;
use App\Enums\ProductType;
use App\Models\Item;
use App\Repositories\Contracts\StockRowRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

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

    public function withSku(string $sku, int $sellerId): Collection
    {
        return Item::query()
            ->forSeller($sellerId)
            // Case-insensitive on every database, as ItemRepository::skuTaken() reads it.
            ->whereRaw('LOWER(sku) = ?', [mb_strtolower(trim($sku))])
            ->get();
    }

    public function withoutSku(string $name, int $sellerId): Collection
    {
        return $this->stockRows($sellerId)->whereNull('sku')->where('name', trim($name))->get();
    }

    public function ofProducts(int $sellerId, Builder $products): Builder
    {
        $productIds = (clone $products)->reorder()->select('items.id');

        return $this->stockRows($sellerId)
            ->where(fn (Builder $q) => $q
                ->whereIn('id', $productIds)
                ->orWhereIn('parent_item_id', clone $productIds))
            // A variation carries its product's name, so this keeps a product's rows together.
            ->orderBy('name')
            // Fixed expressions, no input: the product's own row, then its variations.
            ->orderByRaw('coalesce(parent_item_id, id)')
            ->orderByRaw('case when parent_item_id is null then 0 else 1 end')
            ->orderBy('selling_price')
            ->orderBy('id');
    }

    /**
     * Every row of the store that carries a stock count of its own.
     *
     * @return Builder<Item>
     */
    private function stockRows(int $sellerId): Builder
    {
        return Item::query()
            ->withCount('variants')
            ->forSeller($sellerId)
            ->where('kind', ItemKind::Product->value)
            // A variation's own type is Simple; only a Variable product's row is left out.
            ->where('product_type', '!=', ProductType::Variable->value);
    }
}
