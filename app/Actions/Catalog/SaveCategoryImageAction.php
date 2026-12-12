<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\Category;
use App\Models\SuperCategory;
use App\Support\CategoryImageUrl;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Sets or replaces the image of a category or super-category. A saved image
 * is locked: there is no remove path, only a replacement.
 *
 * A new file goes to the public disk under `categories/` or
 * `super-categories/` with a random name. The old file is deleted only when
 * it is one this Action wrote (CategoryImageUrl::isStored), so a legacy URL
 * or odd value in the column can never point the delete at another file.
 * The upload itself is validated (mime + size) by the calling form.
 */
final class SaveCategoryImageAction
{
    public const MAX_KILOBYTES = 1024;

    public const MIMES = ['jpg', 'jpeg', 'png', 'webp'];

    public const MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public function handle(Category|SuperCategory $record, ?UploadedFile $image): void
    {
        if ($image === null) {
            return;
        }

        $disk = Storage::disk('public');
        $old = $record->image_path;

        $path = $image->store(CategoryImageUrl::folderFor($record), 'public');

        if ($path === false) {
            throw new RuntimeException('The image could not be saved. Please try again.');
        }

        $record->forceFill(['image_path' => $path])->save();

        if (CategoryImageUrl::isStored($old) && $old !== $record->image_path) {
            $disk->delete($old);
        }
    }

    /** Clear the image and delete its file once the record no longer points at it. */
    public function remove(Category|SuperCategory $record): void
    {
        $old = $record->image_path;

        $record->forceFill(['image_path' => null])->save();

        if (CategoryImageUrl::isStored($old)) {
            Storage::disk('public')->delete($old);
        }
    }
}
