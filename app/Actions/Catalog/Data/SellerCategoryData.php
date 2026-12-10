<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Data;

/**
 * What a seller may state about one of their categories. The store and the
 * kind are never part of it: they come from the session and the screen.
 */
final readonly class SellerCategoryData
{
    public function __construct(
        public string $name,
        public int $categoryId,
        public int $sortOrder,
        public bool $isActive,
    ) {}

    /** @param  array<string, mixed>  $input */
    public static function fromArray(array $input): self
    {
        $active = $input['is_active'] ?? true;

        return new self(
            name: trim((string) ($input['name'] ?? '')),
            categoryId: (int) ($input['category_id'] ?? 0),
            sortOrder: max(0, (int) ($input['sort_order'] ?? 0)),
            isActive: is_bool($active)
                ? $active
                : ! in_array(strtolower(trim((string) $active)), ['0', 'no', 'false'], true),
        );
    }
}
