<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Catalog\Data\ItemPhotoReplacement;
use App\Models\Item;
use App\Models\ItemImage;
use App\Pictures\SmallCopy;
use App\Support\Approval\ProductContents;
use App\Support\ItemPhotoUrl;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Writes the photos of a product, service or variation in the order the
 * seller chose: the first becomes the cover (`items.image_path`), the rest become `item_images` rows by
 * position. StoreItemPhotosAction stores the new files first.
 *
 * Each current photo comes back kept (its path), replaced (an
 * ItemPhotoReplacement naming it) or not at all (removed). A replaced or
 * removed photo's file is deleted once the save is final, unless another
 * item, or a change waiting for approval, still uses it.
 */
final class SaveItemPhotosAction
{
    public const MAX = StoreItemPhotosAction::MAX;

    public function __construct(
        private readonly StoreItemPhotosAction $files,
        private readonly DeleteUnusedItemPhotosAction $cleanup,
    ) {}

    /** @param  list<string|UploadedFile|ItemPhotoReplacement>  $ordered  kept paths, replacements and new uploads, cover first */
    public function handle(Item $item, array $ordered): void
    {
        $current = ProductContents::photos($item);
        $paths = $this->files->handle((int) $item->seller_id, $item->kind, $ordered, $current);

        try {
            $this->attach($item, $paths);
        } catch (Throwable $e) {
            Storage::disk('public')->delete(SmallCopy::with(array_diff($paths, $current)));

            throw $e;
        }
    }

    /**
     * Gives the item photos already stored, such as those of an approved
     * change. Only its own current photos and this store's own uploads are
     * taken, so no other store's file can be shown.
     *
     * @param  list<string>  $paths  cover first
     */
    public function attach(Item $item, array $paths): void
    {
        $sellerId = (int) $item->seller_id;
        $current = ProductContents::photos($item);
        $paths = array_slice(array_values(array_unique(array_filter(
            $paths,
            fn (string $path): bool => in_array($path, $current, true) || ItemPhotoUrl::isStored($path, $sellerId),
        ))), 0, self::MAX);

        DB::transaction(function () use ($item, $paths): void {
            $item->forceFill(['image_path' => $paths[0] ?? null])->save();

            // A plain where, not images(): a DELETE with ORDER BY is not portable.
            ItemImage::query()->where('item_id', $item->id)->delete();

            foreach (array_slice($paths, 1) as $index => $path) {
                ItemImage::query()->create(['item_id' => $item->id, 'path' => $path, 'position' => $index + 1]);
            }
        });

        DB::afterCommit(fn () => $this->cleanup->handle(array_diff($current, $paths), $sellerId));

        $item->unsetRelation('images');
    }
}
