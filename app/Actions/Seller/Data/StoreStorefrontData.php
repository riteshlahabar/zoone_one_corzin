<?php

declare(strict_types=1);

namespace App\Actions\Seller\Data;

use Illuminate\Http\UploadedFile;

/**
 * What customers see of a store: logo, cover, description, prep time and, for
 * a lodge, the facilities all its rooms share.
 * There is no "remove" flag: a saved logo or cover can only be replaced.
 */
final readonly class StoreStorefrontData
{
    /** @param  list<array{name: string, icon: string}>|null  $facilities  in the order shown; null leaves them as they are */
    public function __construct(
        public ?string $description,
        public int $prepMinutes,
        public ?UploadedFile $logo,
        public ?UploadedFile $cover,
        public bool $removeLogo = false,
        public bool $removeCover = false,
        public ?array $facilities = null,
    ) {}

    /** @param  array<string, mixed>  $input */
    public static function fromArray(array $input): self
    {
        $description = trim((string) ($input['description'] ?? ''));

        return new self(
            description: $description === '' ? null : $description,
            prepMinutes: (int) $input['prep_minutes'],
            logo: ($input['logo'] ?? null) instanceof UploadedFile ? $input['logo'] : null,
            cover: ($input['cover'] ?? null) instanceof UploadedFile ? $input['cover'] : null,
            removeLogo: (bool) ($input['remove_logo'] ?? false),
            removeCover: (bool) ($input['remove_cover'] ?? false),
            facilities: $input['facilities'] ?? null,
        );
    }
}
