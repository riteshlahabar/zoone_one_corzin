<?php

declare(strict_types=1);

namespace App\Support\Approval;

use App\Actions\Catalog\SaveItemAttributeValuesAction;
use App\Models\Item;

/**
 * A fingerprint of what the admin reads on the review page. The decision
 * carries it back: when it no longer matches, the seller changed the product
 * in between and nothing is decided. Stock is left out, since it is not what
 * is being approved and may move at any moment.
 */
final class ReviewVersion
{
    public function __construct(private readonly SaveItemAttributeValuesAction $attributes) {}

    public function of(Item $product): string
    {
        $parts = $product->isApprovedProduct()
            ? ['change', $product->changeRequest?->change()->signature()]
            : ['new', $this->row($product), $this->attributes->formValues($product),
                $product->variants()->get()->map(fn (Item $variant): array => [
                    (int) $variant->id, $this->row($variant), ProductContents::options($variant),
                ])->all()];

        return hash('sha256', (string) json_encode([$product->id, $product->status->value, ...$parts]));
    }

    /** @return array<string, mixed> */
    private function row(Item $item): array
    {
        $row = ['photos' => ProductContents::photos($item)];

        foreach (array_keys(ApprovalRules::LABELS) as $column) {
            if (! in_array($column, ['stock_qty', 'is_in_stock'], true)) {
                $row[$column] = ApprovalRules::plain($column, $item->getAttribute($column));
            }
        }

        return $row;
    }
}
