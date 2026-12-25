<?php

declare(strict_types=1);

namespace App\Actions\Lodging\Data;

use App\Actions\Catalog\Data\ItemPhotoReplacement;
use Illuminate\Http\UploadedFile;

/** What the lodge filled in for one room type. */
final readonly class RoomTypeData
{
    /**
     * @param  list<RoomData>  $rooms  all its rooms: one it has now that is not listed here is removed
     * @param  list<string|UploadedFile|ItemPhotoReplacement>|null  $photos  cover first: kept paths, replacements and
     *                                                                       new uploads; null leaves the photos as they are (an import)
     */
    public function __construct(
        public string $name,
        public int $pricePerNightPaise,
        public int $maxGuests,
        public array $rooms,
        public ?array $photos = null,
    ) {}
}
