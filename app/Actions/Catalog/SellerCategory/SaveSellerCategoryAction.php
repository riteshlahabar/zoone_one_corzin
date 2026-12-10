<?php

declare(strict_types=1);

namespace App\Actions\Catalog\SellerCategory;

use App\Actions\Catalog\Data\SellerCategoryData;
use App\Enums\ItemKind;
use App\Exceptions\SellerCategoryBlockedException;
use App\Models\Item;
use App\Models\Seller;
use App\Models\SellerCategory;
use App\Repositories\Contracts\SellerCategoryRepositoryContract;
use App\Support\SellerItemKinds;
use Illuminate\Support\Facades\DB;

/**
 * Create or edit one of a store's own categories. Create and edit share
 * every rule, so they are one use case:
 *
 *  - the store must sell this kind at all;
 *  - an edited row must be this store's, of this kind;
 *  - the linked admin category must be one the store registered for, under
 *    a super-category of this kind (or Both);
 *  - the name is unique per store and kind.
 *
 * Relinking a category moves its items' category_id with it, so listing,
 * commission and GST follow the new link at once.
 */
final class SaveSellerCategoryAction
{
    public function __construct(private readonly SellerCategoryRepositoryContract $categories) {}

    public function handle(Seller $seller, ItemKind $kind, SellerCategoryData $data, ?SellerCategory $existing = null): SellerCategory
    {
        $sellerId = (int) $seller->id;
        $this->assertAllowed($seller, $kind, $data, $existing);

        return DB::transaction(function () use ($sellerId, $kind, $data, $existing): SellerCategory {
            $attributes = [
                'name' => $data->name,
                'category_id' => $data->categoryId,
                'sort_order' => $data->sortOrder,
                'is_active' => $data->isActive,
            ];

            if ($existing === null) {
                return SellerCategory::query()->create([
                    ...$attributes, 'seller_id' => $sellerId, 'kind' => $kind->value,
                ]);
            }

            $relinked = (int) $existing->category_id !== $data->categoryId;
            $existing->update($attributes);

            if ($relinked) {
                Item::query()->where('seller_category_id', $existing->id)
                    ->update(['category_id' => $data->categoryId]);
            }

            return $existing->refresh();
        });
    }

    private function assertAllowed(Seller $seller, ItemKind $kind, SellerCategoryData $data, ?SellerCategory $existing): void
    {
        $sellerId = (int) $seller->id;

        if (! SellerItemKinds::allows($seller->loadMissing('superCategory'), $kind)) {
            throw new SellerCategoryBlockedException('Your store does not sell '.strtolower($kind->label()).'s.');
        }

        if ($existing !== null && ((int) $existing->seller_id !== $sellerId || $existing->kind !== $kind)) {
            throw new SellerCategoryBlockedException('That category is not one of yours.');
        }

        $length = mb_strlen($data->name);

        if ($length < 2 || $length > 50) {
            throw new SellerCategoryBlockedException('The category name must be 2 to 50 characters.');
        }

        if (! $this->categories->isLinkable($sellerId, $kind, $data->categoryId)) {
            throw new SellerCategoryBlockedException(
                'Choose one of your own registered marketplace categories.', 'category_id',
            );
        }

        if ($this->categories->nameTaken($sellerId, $kind, $data->name, $existing?->id)) {
            throw new SellerCategoryBlockedException('You already have a category with this name.');
        }
    }
}
