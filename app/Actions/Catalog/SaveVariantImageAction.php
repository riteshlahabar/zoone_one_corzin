<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\Item;
use App\Support\ItemPhotoUrl;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * The optional image of one variation (point 20, decision 10), stored on the
 * variation row's own image_path. Without one, the product's main image is
 * shown (ItemPhotoUrl::forItem). A replaced or removed file is deleted.
 */
final class SaveVariantImageAction
{
    public function handle(Item $variant, ?UploadedFile $upload, bool $remove = false): void
    {
        if ($upload === null && ! $remove) {
            return;
        }

        $old = $variant->image_path;
        $path = $upload?->store(ItemPhotoUrl::folderFor((int) $variant->seller_id, $variant->kind), 'public');

        $variant->forceFill(['image_path' => $path])->save();

        if ($old !== null && $old !== $path && ItemPhotoUrl::isStored($old)
            && ! Item::query()->where('image_path', $old)->exists()) {
            Storage::disk('public')->delete($old);
        }
    }
}
