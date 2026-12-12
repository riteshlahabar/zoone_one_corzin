<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Data;

use App\Support\Money;

/**
 * Validated input for one variation of a product. A Variable product's
 * variation is a combination of options (attribute id => option id); an older
 * size or pack variant of a Simple product has a free-text label instead.
 */
final readonly class VariantData
{
    /** @param  array<int, int>  $options */
    public function __construct(
        public string $label,
        public Money $price,
        public ?string $sku,
        /** Null for a food portion: available or not, never counted (decision #51). */
        public ?int $stockQty,
        public bool $isInStock,
        public ?Money $originalPrice = null,
        public array $options = [],
    ) {}

    /** @param  array<string, mixed>  $input */
    public static function fromArray(array $input): self
    {
        $sku = trim((string) ($input['sku'] ?? ''));
        $original = trim((string) ($input['compare_at_rupees'] ?? ''));
        $options = [];
        foreach ((array) ($input['options'] ?? []) as $attributeId => $optionId) {
            if ($optionId !== '' && $optionId !== null) {
                $options[(int) $attributeId] = (int) $optionId;
            }
        }

        return new self(
            label: trim((string) ($input['label'] ?? '')),
            price: Money::fromRupees((string) $input['price_rupees']),
            sku: $sku === '' ? null : $sku,
            stockQty: trim((string) ($input['stock_qty'] ?? '')) === '' ? null : max(0, (int) $input['stock_qty']),
            isInStock: (bool) ($input['is_in_stock'] ?? true),
            originalPrice: $original === '' ? null : Money::fromRupees($original),
            options: $options,
        );
    }
}
