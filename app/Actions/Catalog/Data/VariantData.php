<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Data;

use App\Support\Money;

/** Validated input for one variant (another size or pack) of a product. */
final readonly class VariantData
{
    public function __construct(
        public string $label,
        public Money $price,
        public ?string $sku,
        public int $stockQty,
        public bool $isInStock,
    ) {}

    /** @param  array<string, mixed>  $input */
    public static function fromArray(array $input): self
    {
        $sku = trim((string) ($input['sku'] ?? ''));

        return new self(
            label: trim((string) $input['label']),
            price: Money::fromRupees((string) $input['price_rupees']),
            sku: $sku === '' ? null : $sku,
            stockQty: max(0, (int) $input['stock_qty']),
            isInStock: (bool) ($input['is_in_stock'] ?? true),
        );
    }
}
