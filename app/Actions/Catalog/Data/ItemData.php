<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Data;

use App\Enums\ItemKind;
use App\Support\Money;
use App\Support\SpecificationList;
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
        /**
         * Seller-panel fields, written only when the caller sent them, so an
         * edit from a screen without them (admin catalog, import) leaves the
         * stored value alone: stock_qty, specifications, return_policy, kind.
         *
         * @var array<string, mixed>
         */
        public array $optional = [],
    ) {}

    /** @param  array<string, mixed>  $input */
    public static function fromArray(array $input): self
    {
        $name = trim((string) $input['name']);
        $slug = trim((string) ($input['slug'] ?? ''));

        return new self(
            sellerId: (int) $input['seller_id'],
            // Optional when a seller category is given: UpsertItemAction sets it from that.
            categoryId: (int) ($input['category_id'] ?? 0),
            name: $name,
            slug: Str::slug($slug !== '' ? $slug : $name),
            sku: self::nullIfBlank($input['sku'] ?? null),
            unitLabel: trim((string) $input['unit_label']),
            description: self::nullIfBlank($input['description'] ?? null),
            imagePath: self::nullIfBlank($input['image_path'] ?? null),
            price: Money::fromRupees((string) $input['price_rupees']),
            isInStock: (bool) ($input['is_in_stock'] ?? true),
            optional: self::optionalFrom($input),
        );
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private static function optionalFrom(array $input): array
    {
        $optional = [];

        if (array_key_exists('stock_qty', $input)) {
            $optional['stock_qty'] = self::countOrNull($input['stock_qty']);
        }

        if (array_key_exists('specifications', $input)) {
            $rows = SpecificationList::parse((string) $input['specifications']);
            $optional['specifications'] = $rows === [] ? null : $rows;
        }

        if (array_key_exists('gst_rate_id', $input)) {
            $optional['gst_rate_id'] = self::countOrNull($input['gst_rate_id']);
        }

        if (array_key_exists('kind', $input)) {
            $optional['kind'] = $input['kind'] instanceof ItemKind
                ? $input['kind']
                : ItemKind::from((string) $input['kind']);
        }

        if (array_key_exists('seller_category_id', $input)) {
            $optional['seller_category_id'] = self::countOrNull($input['seller_category_id']);
        }

        if (array_key_exists('return_policy', $input)) {
            $optional['return_policy'] = self::nullIfBlank($input['return_policy']);
        }

        return [...$optional, ...ItemExtras::fromInput($input)];
    }

    /** The kind the caller set, or null when it leaves the stored one alone. */
    public function kind(): ?ItemKind
    {
        return $this->optional['kind'] ?? null;
    }

    /** The store category the caller chose, or null when it sent none. */
    public function sellerCategoryId(): ?int
    {
        return $this->optional['seller_category_id'] ?? null;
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
            // Only when the caller set one: photos are written by
            // SaveItemPhotosAction, so a form or import save without a photo
            // field must never wipe the stored cover.
            ...($this->imagePath === null ? [] : ['image_path' => $this->imagePath]),
            'price_paise' => $this->price->toPaise(),
            'is_in_stock' => $this->isInStock,
            ...$this->optional,
        ];
    }

    /** Blank means "not counted"; anything else is a whole, non-negative count. */
    private static function countOrNull(mixed $value): ?int
    {
        $value = trim((string) $value);

        return $value === '' ? null : max(0, (int) $value);
    }

    private static function nullIfBlank(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
