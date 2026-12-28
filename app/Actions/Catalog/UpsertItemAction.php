<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Catalog\Data\ItemData;
use App\Enums\BusinessType;
use App\Enums\ItemKind;
use App\Enums\ProductType;
use App\Models\Category;
use App\Models\Item;
use App\Models\Seller;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Repositories\Contracts\SellingUnitRepositoryContract;
use App\Support\ItemFiling;
use App\Support\SellerItemKinds;
use InvalidArgumentException;

/**
 * Create or update one catalog row. Create and update share every rule here,
 * so they are one use case rather than two classes that drift apart.
 *
 * Status is never touched: a new row is a Draft; PublishOwnItemAction sends it
 * for approval (a service goes live). An approved product is never saved here
 * by its seller: SaveApprovedProductAction stages the change first. Kind (product or service) is written only when the caller sets
 * it; a new row without one is a product, the column's default.
 */
final class UpsertItemAction
{
    public function handle(ItemData $data, ?Item $item = null): Item
    {
        $attributes = $this->attributesFor($data, $item);

        if ($item === null) {
            return Item::query()->create($attributes);
        }

        $item->update($attributes);

        // Variants and packages are filed where their product or service is.
        Item::query()->where('parent_item_id', $item->id)->update(['category_id' => $item->category_id]);

        return $item->refresh();
    }

    /**
     * The columns this save would write, every rule checked and nothing
     * written: a change to an approved product is checked the same way before
     * it waits for ZooneOne.
     *
     * @return array<string, mixed>
     */
    public function attributesFor(ItemData $data, ?Item $item = null): array
    {
        $seller = Seller::query()->with('category.parent')->findOrFail($data->sellerId);

        $attributes = $data->toAttributes();

        $this->assertFiledInStore((int) $attributes['category_id'], $seller);
        $this->assertKindSoldByStore($data, $seller, $item);
        $this->assertVariationsHaveSubcategory($attributes, $seller, $item);

        $this->assertSameBusinessType((int) $attributes['category_id'], $item);
        $this->assertFieldsOfType($attributes, $seller->businessType() ?? BusinessType::Product, $item);

        // Veg / non-veg / egg belongs to Food stores only (decision #51).
        // Elsewhere a posted value is dropped, never stored.
        if ($seller->businessType() !== BusinessType::Food) {
            unset($attributes['food_type']);
        }

        $this->assertPricesAndSku($attributes, $item);

        // Only a product can be variable; a service is always simple.
        if (($attributes['kind'] ?? $item?->kind) === ItemKind::Service) {
            $attributes['product_type'] = ProductType::Simple;
            $attributes['unit_quantity'] = $attributes['selling_unit_id'] = null;
        }

        $this->assertUnit($attributes);

        return $attributes;
    }

    /**
     * Every product or service is filed under a subcategory of the store's own
     * marketplace categories, or directly in its main category (ItemFiling).
     * Checked here, not only on the form, so no screen or import can file one
     * anywhere else.
     */
    private function assertFiledInStore(int $categoryId, Seller $seller): void
    {
        if (! ItemFiling::allows($seller, $categoryId)) {
            throw new InvalidArgumentException(
                'Choose a subcategory of this store\'s own marketplace category, or none to list it under the main category.'
            );
        }
    }

    /**
     * Variations are built on their subcategory's options, so a product that
     * is variable, or already has variations, keeps one. A service's packages
     * are not variations.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function assertVariationsHaveSubcategory(array $attributes, Seller $seller, ?Item $item): void
    {
        if (($attributes['kind'] ?? $item?->kind) === ItemKind::Service || ItemFiling::hasSubcategory((int) $attributes['category_id'])) {
            return;
        }

        if (($attributes['product_type'] ?? $item?->product_type) === ProductType::Variable || $item?->variants()->exists()) {
            throw new InvalidArgumentException(ItemFiling::variationsNeedSubcategory($seller->businessType() === BusinessType::Food));
        }
    }

    /**
     * Decision #59: a listing never moves between Product, Food and Service.
     * Another subcategory of the same business type is fine; for a different
     * type the seller creates a new listing, so orders, bookings and money
     * records keep pointing at the row they were made with.
     */
    private function assertSameBusinessType(int $categoryId, ?Item $item): void
    {
        if ($item === null) {
            return;
        }

        $was = $item->businessType();
        $now = Category::query()->with('parent')->find($categoryId)?->businessType();

        if ($was !== null && $now !== null && $was !== $now) {
            throw new InvalidArgumentException(
                'A '.strtolower($was->label()).' item cannot become a '.strtolower($now->label()).' item. Add it as a new item instead.'
            );
        }
    }

    /**
     * Decision #58: each form writes only its own fields. A food item has no
     * SKU or stock count (available / unavailable instead, decision #51), and
     * only a food item has a preparation time. A posted value that does not
     * belong is refused, not silently stored.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function assertFieldsOfType(array &$attributes, BusinessType $type, ?Item $item): void
    {
        $kind = $attributes['kind'] ?? $item?->kind;

        if ($kind === ItemKind::Service) {
            if (($attributes['prep_minutes'] ?? null) !== null) {
                throw new InvalidArgumentException('A service has no preparation time.');
            }

            return;
        }

        if ($type === BusinessType::Food) {
            if (($attributes['sku'] ?? null) !== null) {
                throw new InvalidArgumentException('A food item has no SKU.');
            }

            // Variable parents keep the 0 SyncItemVariantsAction gives them.
            $variable = ($attributes['product_type'] ?? $item?->product_type) === ProductType::Variable;
            if (! $variable && array_key_exists('stock_qty', $attributes) && $attributes['stock_qty'] !== null) {
                throw new InvalidArgumentException('A food item has no stock count: mark it available or unavailable.');
            }

            return;
        }

        if (($attributes['prep_minutes'] ?? null) !== null) {
            throw new InvalidArgumentException('Only a food item has a preparation time.');
        }
    }

    /**
     * Checked here as well as on the forms: the selling price is never above
     * the original price, and a SKU is unique within the store (decision 9).
     *
     * @param  array<string, mixed>  $attributes
     */
    private function assertPricesAndSku(array $attributes, ?Item $item): void
    {
        $original = $attributes['compare_at_price_paise'] ?? null;
        if ($original !== null && ($attributes['kind'] ?? $item?->kind) !== ItemKind::Service
            && (int) $attributes['price_paise'] > (int) $original) {
            throw new InvalidArgumentException('The selling price cannot be more than the original price.');
        }

        $sku = $attributes['sku'] ?? null;
        if ($sku !== null && app(ItemRepositoryContract::class)->skuTaken((string) $sku, (int) $attributes['seller_id'], $item?->id)) {
            throw new InvalidArgumentException('Another product or variation of your store already uses this SKU.');
        }
    }

    /**
     * Whether this seller may choose the unit is UnitChoices' to say. Here a
     * change approved after admin switched the unit off must still apply.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function assertUnit(array $attributes): void
    {
        $unitId = $attributes['selling_unit_id'];

        if (($unitId === null) !== ($attributes['unit_quantity'] === null)
            || ($unitId !== null && app(SellingUnitRepositoryContract::class)->find($unitId) === null)) {
            throw new InvalidArgumentException('Its selling unit is incomplete or no longer exists. Choose the quantity and unit again.');
        }
    }

    /**
     * A Product store cannot add a service, nor a Services store a product.
     * An edit that keeps the row's existing kind is always allowed, so a row
     * listed before a store changed type can still be corrected.
     */
    private function assertKindSoldByStore(ItemData $data, Seller $seller, ?Item $item): void
    {
        $kind = $data->kind();

        if ($kind === null || ($item !== null && $item->kind === $kind)) {
            return;
        }

        if ($item !== null) {
            throw new InvalidArgumentException('An item cannot change between product and service. Add it as a new item instead.');
        }

        if (! SellerItemKinds::allows($seller, $kind)) {
            throw new InvalidArgumentException(
                'This store cannot list a '.strtolower($kind->label()).'.'
            );
        }
    }
}
