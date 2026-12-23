<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Enums\BusinessType;
use App\Enums\ItemKind;
use App\Models\Item;
use App\Repositories\Contracts\StockRowRepositoryContract;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * How many of one product or variation a store has, typed on the Stock &
 * price board or read from its stock file.
 *
 * Stock changes at once, as it does on the item form (ApprovalRules::AT_ONCE):
 * no approval and no change request. 0 is sold out (Item::isSoldOut); more
 * than 0 sells again, so the store's own in-stock flag is switched on with it.
 * ZooneOne's withdrawal is never touched, and a withdrawn row is locked.
 */
final class SetStockQuantityAction
{
    public const MAX = 1000000;

    public function __construct(private readonly StockRowRepositoryContract $rows) {}

    /** The row is looked up within this store only, so another store's id finds nothing. */
    public function handle(int $sellerId, int $itemId, int $quantity): Item
    {
        if ($quantity < 0 || $quantity > self::MAX) {
            throw new InvalidArgumentException('The stock quantity must be from 0 to '.number_format(self::MAX).'.');
        }

        return DB::transaction(function () use ($sellerId, $itemId, $quantity): Item {
            // Held while it is written, so an order taking stock at the same moment waits.
            $row = $this->rows->lock($itemId, $sellerId)
                ?? throw new InvalidArgumentException('That item is not in your catalog.');

            $this->assertCounted($row);

            $row->update($quantity > 0 ? ['stock_qty' => $quantity, 'is_in_stock' => true] : ['stock_qty' => 0]);

            return $row;
        });
    }

    private function assertCounted(Item $row): void
    {
        $product = $row->parent ?? $row;

        if ($row->is_stock_blocked || $product->is_stock_blocked) {
            throw new InvalidArgumentException('Locked by ZooneOne: this item was deactivated, so its stock cannot be changed.');
        }

        if ($product->kind !== ItemKind::Product) {
            throw new InvalidArgumentException('A service has no stock count.');
        }

        if ($row->parent_item_id === null && $row->isVariable()) {
            throw new InvalidArgumentException('A variable product has no stock of its own: change the stock of its variations.');
        }

        // Decisions #51 and #58: a dish is available or not, never counted.
        if ($product->businessType() === BusinessType::Food) {
            throw new InvalidArgumentException('A dish has no stock count: mark it available or not available.');
        }
    }
}
