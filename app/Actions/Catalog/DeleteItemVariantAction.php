<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Exceptions\DeleteBlockedException;
use App\Models\Item;
use App\Models\OrderLine;

/**
 * Remove a variant the store no longer sells. One that has been ordered is
 * part of order history (order_lines restrict the delete), so it is refused
 * with a nudge to switch it out of stock instead.
 */
final class DeleteItemVariantAction
{
    /** @throws DeleteBlockedException */
    public function handle(Item $variant): void
    {
        $orders = OrderLine::query()->where('item_id', $variant->id)->count();

        if ($orders > 0) {
            throw DeleteBlockedException::because('option', [str('order')->plural($orders)->toString() => $orders]);
        }

        $variant->delete();
    }
}
