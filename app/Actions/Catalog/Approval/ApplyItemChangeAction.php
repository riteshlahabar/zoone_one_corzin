<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Approval;

use App\Actions\Catalog\Data\ItemData;
use App\Actions\Catalog\Data\VariantData;
use App\Actions\Catalog\SaveItemAttributeValuesAction;
use App\Actions\Catalog\SaveItemPhotosAction;
use App\Actions\Catalog\SaveItemVariantAction;
use App\Actions\Catalog\SyncItemVariantsAction;
use App\Actions\Catalog\UpsertItemAction;
use App\Enums\FoodType;
use App\Enums\ProductType;
use App\Models\GstRate;
use App\Models\Item;
use App\Repositories\Contracts\ProductApprovalRepositoryContract;
use App\Support\Approval\ApprovalRules;
use App\Support\Approval\ProposedChange;
use App\Support\Money;
use InvalidArgumentException;

/**
 * Writes an approved change to the live product through the Actions that save
 * any product, so every rule is checked again as things stand now. Prices and
 * stock come from the live rows, never from the change, except where the
 * change itself brings the price: a new variation or another product type.
 *
 * Called by ApproveProductAction only, inside its transaction and with the
 * product's row held. The ids inside the change are looked up under this
 * product again; photo paths are accepted by SaveItemPhotosAction only from
 * this store's own folder.
 */
final class ApplyItemChangeAction
{
    public function __construct(
        private readonly UpsertItemAction $products,
        private readonly SaveItemAttributeValuesAction $attributes,
        private readonly SaveItemPhotosAction $photos,
        private readonly SaveItemVariantAction $variants,
        private readonly SyncItemVariantsAction $sync,
        private readonly ProductApprovalRepositoryContract $approvals,
    ) {}

    public function handle(Item $live): Item
    {
        $request = $this->approvals->changeOf((int) $live->id)
            ?? throw new InvalidArgumentException('Its change was withdrawn.');
        $change = $request->change();

        // Gone before the photos are attached: the clean-up after it keeps
        // every file a waiting change still names.
        $request->delete();

        if (isset($change->fields['gst_rate_id'])
            && ! GstRate::query()->whereKey((int) $change->fields['gst_rate_id'])->where('is_active', true)->exists()) {
            throw new InvalidArgumentException('Its GST rate is switched off.');
        }

        if ($change->fields !== []) {
            $live = $this->products->handle($this->dataFor($live, $change->fields), $live);
        }

        if ($change->attributes !== null) {
            $this->attributes->handle($live, $change->attributes, $change->removeStale);
        }

        if ($change->photos !== null) {
            $this->photos->attach($live, $change->photos);
        }

        $this->applyVariations($live, $change);

        if (isset($change->fields['product_type']) && $live->isVariable() && ! $live->variants()->exists()) {
            throw new InvalidArgumentException('It becomes a product with variations but has none yet, so customers could not buy it.');
        }

        $this->sync->handle($live->refresh());

        return $live->refresh();
    }

    private function applyVariations(Item $live, ProposedChange $change): void
    {
        foreach ($change->variants as $id => $parts) {
            $variant = Item::query()->where('parent_item_id', $live->id)->find($id)
                ?? throw new InvalidArgumentException('One of the changed variations does not exist any more.');

            $this->variants->handle($live, new VariantData(
                label: (string) ($parts['label'] ?? $variant->unit_label),
                price: $variant->price(),
                sku: array_key_exists('sku', $parts) ? $parts['sku'] : $variant->sku,
                stockQty: $variant->stock_qty,
                isInStock: (bool) $variant->is_in_stock,
                originalPrice: $variant->originalPrice(),
                options: $parts['options'] ?? $variant->attributeValues()->whereNotNull('attribute_option_id')
                    ->pluck('attribute_option_id', 'attribute_id')->map(fn ($option): int => (int) $option)->all(),
            ), $variant);

            if (isset($parts['photos'])) {
                $this->photos->attach($variant, $parts['photos']);
            }
        }

        foreach ($change->newVariants as $entry) {
            $variant = $this->variants->handle($live, new VariantData(
                label: $entry['label'],
                price: Money::fromPaise($entry['price_paise']),
                sku: $entry['sku'],
                stockQty: $entry['stock_qty'],
                isInStock: $entry['is_in_stock'],
                originalPrice: $entry['compare_at_price_paise'] === null ? null : Money::fromPaise($entry['compare_at_price_paise']),
                options: $entry['options'],
            ));

            if ($entry['photos'] !== []) {
                $this->photos->attach($variant, $entry['photos']);
            }
        }
    }

    /** @param  array<string, mixed>  $fields */
    private function dataFor(Item $live, array $fields): ItemData
    {
        $value = fn (string $column): mixed => array_key_exists($column, $fields) ? $fields[$column] : $live->getAttribute($column);
        $own = array_flip(['category_id', 'name', 'sku', ...ApprovalRules::UNIT, 'description', 'price_paise', 'is_in_stock']);

        return new ItemData(
            sellerId: (int) $live->seller_id,
            categoryId: (int) $value('category_id'),
            name: (string) $value('name'),
            slug: (string) $live->slug,
            sku: $value('sku'),
            unitLabel: (string) $value('unit_label'),
            description: $value('description'),
            imagePath: null,
            price: Money::fromPaise((int) $value('price_paise')),
            isInStock: (bool) $value('is_in_stock'),
            optional: [
                // The original price only when the change brings it: the live
                // one stays whatever the seller has set since.
                ...array_diff_key($fields, $own),
                ...(isset($fields['product_type']) ? ['product_type' => ProductType::from((string) $fields['product_type'])] : []),
                ...(isset($fields['food_type']) ? ['food_type' => FoodType::tryFrom((string) $fields['food_type']) ?? FoodType::NotApplicable] : []),
            ],
            unitQuantity: $value('unit_quantity'),
            sellingUnitId: $value('selling_unit_id') === null ? null : (int) $value('selling_unit_id'),
        );
    }
}
