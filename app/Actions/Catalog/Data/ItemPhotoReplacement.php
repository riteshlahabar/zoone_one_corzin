<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Data;

use Illuminate\Http\UploadedFile;

/**
 * One saved item photo swapped for a new file, in place. `replaces` is only a
 * claim: SaveItemPhotosAction honours it only when it is one of the item's
 * own current paths, read from the database.
 */
final readonly class ItemPhotoReplacement
{
    public function __construct(
        public string $replaces,
        public UploadedFile $file,
    ) {}
}
