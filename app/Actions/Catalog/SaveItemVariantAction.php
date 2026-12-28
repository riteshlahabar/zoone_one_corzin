<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Catalog\Data\VariantData;
use App\Enums\BusinessType;
use App\Enums\ItemKind;
use App\Models\Item;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Support\ItemFiling;
use App\Support\ItemSlug;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Creates or updates one variation row (a child of its product), so carts and
 * orders keep pointing at a row of `items` as before. On a Variable product
 * the variation is a combination of the subcategory's variation attributes,
 * unique within the product; its label is made from the chosen options.
 */
final class SaveItemVariantAction
{
    public const FIELD_OPTIONS = 1;

    public const FIELD_SKU = 2;

    public const FIELD_PRICE = 3;

    public function __construct(
        private readonly ItemSlug $slugs,
        private readonly ItemRepositoryContract $items,
        private readonly SaveItemAttributeValuesAction $attributes,
        private readonly SyncItemVariantsAction $sync,
    ) {}

    public function handle(Item $product, VariantData $data, ?Item $variant = null): Item
    {
        $label = $this->checkedLabel($product, $data, $variant);
        $food = $product->businessType() === BusinessType::Food;

        $attributes = [
            'unit_label' => $label,
            'price_paise' => $data->price->toPaise(),
            'compare_at_price_paise' => $data->originalPrice?->toPaise(),
            'sku' => $data->sku,
            // An older variation that was never counted stays so.
            'stock_qty' => $food || ($variant !== null && $variant->stock_qty === null) ? $data->stockQty : ($data->stockQty ?? 0),
            'is_in_stock' => $data->isInStock,
        ];

        $saved = DB::transaction(function () use ($product, $data, $variant, $attributes, $label): Item {
            if ($variant !== null) {
                $variant->update($attributes);
            } else {
                $variant = new Item([
                    ...$attributes,
                    'seller_id' => $product->seller_id,
                    'category_id' => $product->category_id,
                    'parent_item_id' => $product->id,
                    'name' => $product->name,
                    'slug' => $this->slugs->free($product->slug.'-'.$label, (int) $product->seller_id),
                ]);
                // Moderation follows the product: a variant is live when its product is.
                $variant->forceFill(['status' => $product->status->value])->save();
            }

            if ($product->isVariable()) {
                $variant->attributeValues()->delete();
                foreach ($data->options as $attributeId => $optionId) {
                    $variant->attributeValues()->create(['attribute_id' => $attributeId, 'attribute_option_id' => $optionId]);
                }
            }

            return $variant;
        });

        $this->sync->handle($product->refresh());

        return $saved->refresh();
    }

    /**
     * Every rule of one variation, with nothing written: the label it would
     * have. A variation of an approved product is checked here before it
     * waits for ZooneOne, and again when it is approved.
     */
    public function checkedLabel(Item $product, VariantData $data, ?Item $variant = null): string
    {
        // A service has packages; a variation of one would sell without approval.
        if ($product->kind !== ItemKind::Product) {
            throw new InvalidArgumentException('Only a product has variations.');
        }

        if ($product->parent_item_id !== null) {
            throw new InvalidArgumentException('A variant cannot have variants of its own.');
        }

        if ($variant !== null && (int) $variant->parent_item_id !== (int) $product->id) {
            throw new InvalidArgumentException('That variant belongs to another product.');
        }

        // Every size, colour, portion or pack belongs to a product with a subcategory.
        if ($variant === null && ! ItemFiling::hasSubcategory((int) $product->category_id)) {
            throw new InvalidArgumentException(ItemFiling::variationsNeedSubcategory($product->businessType() === BusinessType::Food), self::FIELD_OPTIONS);
        }

        $label = $product->isVariable() ? $this->combinationLabel($product, $data, $variant) : $data->label;

        if ($data->sku !== null && $this->items->skuTaken($data->sku, (int) $product->seller_id, $variant?->id)) {
            throw new InvalidArgumentException('Another product or variation of your store already uses this SKU.', self::FIELD_SKU);
        }

        // A food portion is available or not; a product variation counts its stock.
        $food = $product->businessType() === BusinessType::Food;
        if ($food && $data->sku !== null) {
            throw new InvalidArgumentException('A food portion has no SKU.', self::FIELD_SKU);
        }
        if ($food && $data->stockQty !== null) {
            throw new InvalidArgumentException('A food portion has no stock count: mark it available or unavailable.');
        }

        // Prices already saved are not judged again when something else changes.
        $samePrices = $variant !== null && $data->price->toPaise() === $variant->price_paise
            && $data->originalPrice?->toPaise() === $variant->compare_at_price_paise;

        if (! $samePrices && $data->originalPrice !== null && $data->price->toPaise() > $data->originalPrice->toPaise()) {
            throw new InvalidArgumentException('The selling price cannot be more than the original price.', self::FIELD_PRICE);
        }

        return $label;
    }

    /** One option of every variation attribute, a combination the product does not have yet. */
    private function combinationLabel(Item $product, VariantData $data, ?Item $variant): string
    {
        $definitions = $this->attributes->variationDefinitions((int) $product->category_id);

        if ($definitions->isEmpty()) {
            throw new InvalidArgumentException('This subcategory has no variation attributes yet. Please contact ZooneOne.', self::FIELD_OPTIONS);
        }

        $parts = [];
        foreach ($definitions as $attribute) {
            $option = $attribute->options->firstWhere('id', $data->options[$attribute->id] ?? 0);
            if ($option === null) {
                throw new InvalidArgumentException("Choose the {$attribute->name} of this variation.", self::FIELD_OPTIONS);
            }
            $parts[] = $option->value;
        }

        if (count($data->options) !== $definitions->count()) {
            throw new InvalidArgumentException('Choose only the listed variation options.', self::FIELD_OPTIONS);
        }

        if ($this->combinationTaken($product, $data->options, $variant)) {
            throw new InvalidArgumentException('This product already has a variation with these options.', self::FIELD_OPTIONS);
        }

        // unit_label holds 40 characters: a longer label ends at a whole word and says so.
        $label = implode(' / ', $parts);

        return mb_strlen($label) <= 40 ? $label : Str::limit($label, 39, '…', preserveWords: true);
    }

    /** @param  array<int, int>  $options */
    private function combinationTaken(Item $product, array $options, ?Item $variant): bool
    {
        ksort($options);

        return $product->variants()
            ->when($variant !== null, fn ($q) => $q->whereKeyNot($variant->id))
            ->with('attributeValues')
            ->get()
            ->contains(function (Item $sibling) use ($options): bool {
                $theirs = $sibling->attributeValues->pluck('attribute_option_id', 'attribute_id')->map(fn ($v) => (int) $v)->all();
                ksort($theirs);

                return $theirs === $options;
            });
    }
}
