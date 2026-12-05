<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Data;

use App\Support\Money;
use Illuminate\Support\Str;

/**
 * Validated input for creating or updating a catalog item.
 *
 * Status is absent on purpose: moderation is its own use case, so no form can
 * publish an item by posting a field.
 */
final readonly class ItemData
{
    public function __construct(
        public int $sellerId,
        public int $categoryId,
        public string $name,
        public string $slug,
        public ?string $sku,
        public string $unitLabel,
        public ?string $description,
        public ?string $imagePath,
        public Money $price,
        public bool $isInStock,
    ) {}

    /** @param  array<string, mixed>  $input */
    public static function fromArray(array $input): self
    {
        $name = trim((string) $input['name']);
        $slug = trim((string) ($input['slug'] ?? ''));

        return new self(
            sellerId: (int) $input['seller_id'],
            categoryId: (int) $input['category_id'],
            name: $name,
            slug: Str::slug($slug !== '' ? $slug : $name),
            sku: self::nullIfBlank($input['sku'] ?? null),
            unitLabel: trim((string) $input['unit_label']),
            description: self::nullIfBlank($input['description'] ?? null),
            imagePath: self::nullIfBlank($input['image_path'] ?? null),
            price: Money::fromRupees((string) $input['price_rupees']),
            isInStock: (bool) ($input['is_in_stock'] ?? true),
        );
    }

    /** @return array<string, mixed> */
    public function toAttributes(): array
    {
        return [
            'seller_id' => $this->sellerId,
            'category_id' => $this->categoryId,
            'name' => $this->name,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'unit_label' => $this->unitLabel,
            'description' => $this->description,
            'image_path' => $this->imagePath,
            'price_paise' => $this->price->toPaise(),
            'is_in_stock' => $this->isInStock,
        ];
    }

    private static function nullIfBlank(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
