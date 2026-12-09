<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Catalog\Data\ItemData;
use App\Models\Category;
use App\Models\Item;
use App\Models\Seller;
use InvalidArgumentException;

/**
 * Create or update one catalog row. Create and update share every rule here,
 * so they are one use case rather than two classes that drift apart.
 *
 * Status is never touched: a new row is a Draft; PublishOwnItemAction or a moderation action
 * moves it on.
 */
final class UpsertItemAction
{
    public function handle(ItemData $data, ?Item $item = null): Item
    {
        $this->assertCategoryStockedByStore($data);

        if ($item === null) {
            return Item::query()->create($data->toAttributes());
        }

        $item->update($data->toAttributes());

        return $item->refresh();
    }

    /**
     * An item must sit in a category of the store's own vertical. Without this a
     * food stall could list a row under Medicine and bypass that vertical's rules.
     */
    private function assertCategoryStockedByStore(ItemData $data): void
    {
        $seller = Seller::query()->findOrFail($data->sellerId);
        $category = Category::query()->findOrFail($data->categoryId);

        if ((int) $category->super_category_id !== (int) $seller->super_category_id) {
            throw new InvalidArgumentException(
                'That category belongs to a different super category than this store.'
            );
        }
    }
}
