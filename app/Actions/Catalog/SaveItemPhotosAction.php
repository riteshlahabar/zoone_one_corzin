<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\Item;
use App\Models\ItemImage;
use App\Support\ItemPhotoUrl;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Writes a product's photos in the order the seller chose: the first becomes
 * the cover (`items.image_path`), the rest become `item_images` rows by
 * position. New files go to the public disk (public/uploads) under
 * `products/{sellerId}/` or `services/{sellerId}/` with a random name;
 * photos the seller removed are deleted.
 *
 * An existing photo is kept only when it is already one of this item's own
 * photos, read from the database here — a path sent from a browser can never
 * attach, or delete, any other file.
 */
final class SaveItemPhotosAction
{
    public const MAX = 8;

    /** @param  list<string|UploadedFile>  $ordered  existing paths and new uploads, cover first */
    public function handle(Item $item, array $ordered): void
    {
        $disk = Storage::disk('public');
        $sellerId = (int) $item->seller_id;
        $current = $this->currentPaths($item);

        $paths = [];
        $written = [];

        try {
            foreach ($ordered as $entry) {
                if (count($paths) >= self::MAX) {
                    break;
                }

                if ($entry instanceof UploadedFile) {
                    $path = $entry->store(ItemPhotoUrl::folderFor($sellerId, $item->kind), 'public');
                    $written[] = $path;
                    $paths[] = $path;
                } elseif (is_string($entry) && in_array($entry, $current, true) && ! in_array($entry, $paths, true)) {
                    $paths[] = $entry;
                }
            }

            DB::transaction(function () use ($item, $paths): void {
                $item->forceFill(['image_path' => $paths[0] ?? null])->save();

                // A plain where, not images(): a DELETE with ORDER BY is not portable.
                ItemImage::query()->where('item_id', $item->id)->delete();

                foreach (array_slice($paths, 1) as $index => $path) {
                    ItemImage::query()->create(['item_id' => $item->id, 'path' => $path, 'position' => $index + 1]);
                }
            });
        } catch (Throwable $e) {
            $disk->delete($written);

            throw $e;
        }

        // Only our own uploads for this store are files to delete; an old
        // http(s) URL simply stops being referenced.
        $gone = array_filter(
            array_diff($current, $paths),
            fn (string $path): bool => ItemPhotoUrl::isStored($path, $sellerId),
        );
        $disk->delete(array_values($gone));

        $item->unsetRelation('images');
    }

    /** @return list<string> */
    private function currentPaths(Item $item): array
    {
        return collect([$item->image_path])
            ->merge(ItemImage::query()->where('item_id', $item->id)->orderBy('position')->pluck('path'))
            ->filter(fn ($path): bool => is_string($path) && $path !== '')
            ->unique()
            ->values()
            ->all();
    }
}
