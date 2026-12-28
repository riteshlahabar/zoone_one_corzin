<?php

declare(strict_types=1);

namespace App\Actions\Setting\Data;

use Illuminate\Http\UploadedFile;

/** What a save does to one stored picture: a new file, remove it, or (neither) leave it. A new file wins. */
final readonly class PictureChange
{
    public function __construct(
        public ?UploadedFile $file = null,
        public bool $remove = false,
    ) {}
}
