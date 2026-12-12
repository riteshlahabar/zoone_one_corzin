<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Exceptions\DeleteBlockedException;
use App\Models\Item;
use App\Models\OrderLine;
use Illuminate\Support\Facades\Storage;

/**
 * Removes one variation. Refused once it has been ordered: order history
 * points at the row. Its own image file goes with it.
 */
final class DeleteItemVariantAction
{
    public function __construct(private readonly SyncItemVariantsAction $sync) {}

    public function handle(Item $variant): void
    {
        $orders = OrderLine::query()->where('item_id', $variant->id)->count();

        if ($orders > 0) {
            throw DeleteBlockedException::because('option', [str('order')->plural($orders)->toString() => $orders]);
        }

        $image = $variant->image_path;
        $product = $variant->parent;
        $variant->delete();

        if ($image !== null && ! Item::query()->where('image_path', $image)->exists()) {
            Storage::disk('public')->delete($image);
        }

        if ($product !== null) {
            $this->sync->handle($product);
        }
    }
}
