<?php

declare(strict_types=1);

namespace App\Actions\Lodging\Data;

use App\Actions\Catalog\Data\ItemPhotoReplacement;
use Illuminate\Http\UploadedFile;

/** One room of a room type as the seller filled it in: a room it has (id), with its name now, or a new one (no id). */
final readonly class RoomData
{
    /**
     * @param  list<string|UploadedFile|ItemPhotoReplacement>|null  $photos  its own, cover first: kept paths, replacements and new
     *                                                                       uploads, at least one; null leaves them as they are (an import)
     */
    public function __construct(
        public string $name,
        public ?int $id = null,
        public ?array $photos = null,
    ) {}
}
