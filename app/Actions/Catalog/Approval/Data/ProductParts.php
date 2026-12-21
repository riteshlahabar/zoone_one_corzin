<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Approval\Data;

use App\Actions\Catalog\Data\ItemPhotoReplacement;
use Illuminate\Http\UploadedFile;

/** What the item form saves beside the product's own columns. */
final readonly class ProductParts
{
    /**
     * @param  array<int|string, mixed>  $attributes  attribute id => value
     * @param  bool  $removeStale  the seller agreed to lose values that no longer apply
     * @param  list<string|UploadedFile|ItemPhotoReplacement>  $photos  cover first
     */
    public function __construct(
        public array $attributes,
        public bool $removeStale,
        public array $photos,
    ) {}
}
