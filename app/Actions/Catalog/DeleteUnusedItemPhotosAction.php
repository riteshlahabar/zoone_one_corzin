<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\Item;
use App\Models\ItemImage;
use App\Support\ItemPhotoUrl;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes the files of photos an item no longer has. A file another item
 * still shows is kept, and only our own uploads are ever deleted: an old
 * http(s) URL simply stops being referenced.
 */
final class DeleteUnusedItemPhotosAction
{
    /** @param  iterable<string|null>  $paths */
    public function handle(iterable $paths, int $sellerId): void
    {
        foreach ($paths as $path) {
            if (ItemPhotoUrl::isStored($path, $sellerId)
                && ! Item::query()->where('image_path', $path)->exists()
                && ! ItemImage::query()->where('path', $path)->exists()) {
                Storage::disk('public')->delete($path);
            }
        }
    }
}
