<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Data;

use Illuminate\Support\Str;

/**
 * Validated input for creating or updating a super-category. Its type is
 * fixed by the data migration and never edited here. Behaviour columns are
 * not carried: the DB defaults fill
 * them on create and an update leaves them alone. The slug is derived from the
 * name; the Action makes it unique.
 */
final readonly class SuperCategoryData
{
    public function __construct(
        public string $name,
        public string $slug,
        public string $icon,
        public ?string $accentColour,
        public int $sortOrder,
        public bool $isActive,
        /** Whether its items carry the veg / non-veg / egg mark. */
        public bool $usesFoodType = false,
    ) {}

    /** @param  array<string, mixed>  $input  Already validated by a Form Request or Livewire rules. */
    public static function fromArray(array $input): self
    {
        $name = trim((string) $input['name']);
        $accent = trim((string) ($input['accent_colour'] ?? ''));

        return new self(
            name: $name,
            slug: Str::slug($name),
            icon: trim((string) $input['icon']),
            accentColour: $accent === '' ? null : $accent,
            sortOrder: (int) ($input['sort_order'] ?? 0),
            isActive: (bool) ($input['is_active'] ?? true),
            usesFoodType: (bool) ($input['uses_food_type'] ?? false),
        );
    }

    /** @return array<string, mixed> Column values for the model, slug excluded. */
    public function toAttributes(): array
    {
        return [
            'name' => $this->name,
            'icon' => $this->icon,
            'accent_colour' => $this->accentColour,
            'sort_order' => $this->sortOrder,
            'is_active' => $this->isActive,
            'uses_food_type' => $this->usesFoodType,
        ];
    }
}
