<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Catalog\Data\ItemPhotoReplacement;
use App\Models\Item;
use App\Models\ItemImage;
use App\Pictures\PicturePurpose;
use App\Pictures\PictureStore;
use App\Support\ItemPhotoUrl;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Writes a product's photos in the order the seller chose: the first becomes
 * the cover (`items.image_path`), the rest become `item_images` rows by
 * position. New files go to the public disk (public/uploads) under
 * `products/{sellerId}/` or `services/{sellerId}/` with a random name.
 *
 * Each current photo comes back kept (its path), replaced (an
 * ItemPhotoReplacement naming it) or not at all (removed). A replaced or
 * removed photo's file is deleted — it belongs to this item only.
 *
 * Current photos are read from the database here — a path sent from a
 * browser can never attach, replace or delete any other file.
 */
final class SaveItemPhotosAction
{
    public const MAX = 8;

    public function __construct(private readonly PictureStore $pictures) {}

    /** @param  list<string|UploadedFile|ItemPhotoReplacement>  $ordered  kept paths, replacements and new uploads, cover first */
    public function handle(Item $item, array $ordered): void
    {
        $disk = Storage::disk('public');
        $sellerId = (int) $item->seller_id;
        $current = $this->currentPaths($item);
        $entries = $this->accepted($ordered, $current);

        $paths = [];
        $written = [];

        try {
            foreach ($entries as $entry) {
                if (is_string($entry)) {
                    $paths[] = $entry;

                    continue;
                }

                $file = $entry instanceof ItemPhotoReplacement ? $entry->file : $entry;
                // One at a time: reduced and written before the next is opened.
                $path = $this->pictures->store($file, PicturePurpose::ItemPhoto, 'public', ItemPhotoUrl::folderFor($sellerId, $item->kind));
                $written[] = $path;
                $paths[] = $path;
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

    /**
     * The entries to write: unknown or repeated paths are dropped; a current
     * photo neither kept nor replaced is removed.
     *
     * @param  list<mixed>  $ordered
     * @param  list<string>  $current
     * @return list<string|UploadedFile|ItemPhotoReplacement>
     */
    private function accepted(array $ordered, array $current): array
    {
        $entries = [];
        $accounted = [];

        foreach ($ordered as $entry) {
            $claim = $entry instanceof ItemPhotoReplacement ? $entry->replaces : (is_string($entry) ? $entry : null);

            if ($claim !== null && (! in_array($claim, $current, true) || in_array($claim, $accounted, true))) {
                continue;
            }

            if ($claim !== null) {
                $accounted[] = $claim;
                $entries[] = $entry;
            } elseif ($entry instanceof UploadedFile) {
                $entries[] = $entry;
            }
        }

        if (count($entries) > self::MAX) {
            throw ValidationException::withMessages([
                'photoOrder' => 'An item can have at most '.self::MAX.' photos.',
            ]);
        }

        return $entries;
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
