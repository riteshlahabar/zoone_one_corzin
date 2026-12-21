<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Exceptions\DeleteBlockedException;
use App\Models\Item;
use App\Models\OrderLine;
use Illuminate\Support\Facades\DB;

/**
 * Removes one variation. Refused once it has been ordered: order history
 * points at the row. Its own photo files go with it.
 */
final class DeleteItemVariantAction
{
    public function __construct(
        private readonly SyncItemVariantsAction $sync,
        private readonly DeleteUnusedItemPhotosAction $photos,
    ) {}

    public function handle(Item $variant): void
    {
        $orders = OrderLine::query()->where('item_id', $variant->id)->count();

        if ($orders > 0) {
            throw DeleteBlockedException::because('option', [str('order')->plural($orders)->toString() => $orders]);
        }

        $paths = $variant->images()->pluck('path')->push($variant->image_path)->all();
        $product = $variant->parent;
        $variant->delete();

        DB::afterCommit(fn () => $this->photos->handle($paths, (int) $variant->seller_id));

        if ($product !== null) {
            $this->sync->handle($product);
        }
    }
}
