<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Data;

use Illuminate\Support\Str;

/**
 * Validated input for creating or updating a category node. The slug is only
 * a base (an imported slug, else the name); the Action makes it unique inside
 * the super-category.
 */
final readonly class CategoryData
{
    public function __construct(
        public int $superCategoryId,
        public ?int $parentId,
        public string $name,
        public string $slug,
        public ?string $icon,
        public ?string $imagePath,
        public int $sortOrder,
        public bool $isActive,
        /** Only keys the caller sent, so an import without the column keeps the stored value. */
        public array $optional = [],
    ) {}

    /** @param  array<string, mixed>  $input */
    public static function fromArray(array $input): self
    {
        $name = trim((string) $input['name']);
        $slug = trim((string) ($input['slug'] ?? ''));

        return new self(
            superCategoryId: (int) $input['super_category_id'],
            parentId: self::intOrNull($input['parent_id'] ?? null),
            name: $name,
            slug: Str::slug($slug !== '' ? $slug : $name),
            icon: self::nullIfBlank($input['icon'] ?? null),
            imagePath: self::nullIfBlank($input['image_path'] ?? null),
            sortOrder: (int) ($input['sort_order'] ?? 0),
            isActive: (bool) ($input['is_active'] ?? true),
            optional: array_key_exists('default_gst_rate_id', $input)
                ? ['default_gst_rate_id' => self::intOrNull($input['default_gst_rate_id'])]
                : [],
        );
    }

    /** @return array<string, mixed> */
    public function toAttributes(): array
    {
        return [
            'super_category_id' => $this->superCategoryId,
            'parent_id' => $this->parentId,
            'name' => $this->name,
            'slug' => $this->slug,
            'icon' => $this->icon,
            'image_path' => $this->imagePath,
            'sort_order' => $this->sortOrder,
            'is_active' => $this->isActive,
            ...$this->optional,
        ];
    }

    private static function nullIfBlank(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private static function intOrNull(mixed $value): ?int
    {
        return ($value === null || $value === '') ? null : (int) $value;
    }
}
