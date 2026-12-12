<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Data;

use App\Enums\BusinessType;
use Illuminate\Support\Str;

/**
 * Validated input for creating or updating a category node. The slug is only
 * a base (an imported slug, else the name); the Action makes it unique inside
 * the business type (a marketplace category's own; a subcategory inherits it). The icon and image columns are never written here:
 * the image goes through SaveCategoryImageAction; the icon is unused.
 */
final readonly class CategoryData
{
    public function __construct(
        public ?BusinessType $businessType,
        public ?int $parentId,
        public string $name,
        public string $slug,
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
            businessType: BusinessType::tryFrom((string) ($input['business_type'] ?? '')),
            parentId: self::intOrNull($input['parent_id'] ?? null),
            name: $name,
            slug: Str::slug($slug !== '' ? $slug : $name),
            sortOrder: (int) ($input['sort_order'] ?? 0),
            isActive: (bool) ($input['is_active'] ?? true),
            optional: array_key_exists('default_gst_rate_id', $input)
                ? ['default_gst_rate_id' => self::intOrNull($input['default_gst_rate_id'])]
                : [],
        );
    }

    /** @return array<string, mixed> */
    /** A subcategory carries no business type of its own: it inherits its parent's. */
    public function withoutBusinessType(): self
    {
        return new self(null, $this->parentId, $this->name, $this->slug, $this->sortOrder, $this->isActive, $this->optional);
    }

    public function toAttributes(): array
    {
        return [
            'business_type' => $this->parentId === null ? $this->businessType : null,
            'parent_id' => $this->parentId,
            'name' => $this->name,
            'slug' => $this->slug,
            'sort_order' => $this->sortOrder,
            'is_active' => $this->isActive,
            ...$this->optional,
        ];
    }

    private static function intOrNull(mixed $value): ?int
    {
        return ($value === null || $value === '') ? null : (int) $value;
    }
}
