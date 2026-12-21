<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\Category;
use App\Pictures\PicturePurpose;
use App\Pictures\PictureStore;
use App\Pictures\SmallCopy;
use App\Support\CategoryImageUrl;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Sets or replaces the image of a category or super-category. A saved image
 * is locked: there is no remove path, only a replacement.
 *
 * A new file goes to the public disk under `categories/` or
 * `super-categories/` with a random name. The old file is deleted only when
 * it is one this Action wrote (CategoryImageUrl::isStored), so a legacy URL
 * or odd value in the column can never point the delete at another file.
 * The form validates the upload; PictureStore checks and reduces it.
 */
final class SaveCategoryImageAction
{
    public const MAX_KILOBYTES = PictureStore::MAX_KILOBYTES;

    public const MIMES = ['jpg', 'jpeg', 'png', 'webp'];

    public const MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public function __construct(private readonly PictureStore $pictures) {}

    public function handle(Category $record, ?UploadedFile $image): void
    {
        if ($image === null) {
            return;
        }

        $disk = Storage::disk('public');
        $old = $record->image_path;

        $path = $this->pictures->store($image, PicturePurpose::Category, 'public', CategoryImageUrl::folderFor($record));

        $record->forceFill(['image_path' => $path])->save();

        if (CategoryImageUrl::isStored($old) && $old !== $record->image_path) {
            $disk->delete(SmallCopy::with($old));
        }
    }

    /** Clear the image and delete its file once the record no longer points at it. */
    public function remove(Category $record): void
    {
        $old = $record->image_path;

        $record->forceFill(['image_path' => null])->save();

        if (CategoryImageUrl::isStored($old)) {
            Storage::disk('public')->delete(SmallCopy::with($old));
        }
    }
}
