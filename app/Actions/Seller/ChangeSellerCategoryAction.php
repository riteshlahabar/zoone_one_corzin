<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Enums\SellerEvent;
use App\Exceptions\SellerCategoryBlockedException;
use App\Models\Category;
use App\Models\Seller;
use App\Models\User;
use App\Support\SellerItemKinds;
use Illuminate\Support\Facades\DB;

/**
 * Admin changes the one marketplace category a store sells in
 * (sellers.category_id). Recorded in the account history.
 *
 *  - Only an active marketplace (top-level) category of the store's own
 *    super-category.
 *  - Refused while the store has any products or services: each of them is
 *    filed under a subcategory of the current category.
 *  - A lodging, petrol pump or market yard store stays in its business type:
 *    what it lists is not items, so the rule above would not see it.
 */
final class ChangeSellerCategoryAction
{
    public const FIELD = 'category_id';

    public function __construct(private readonly RecordSellerEventAction $record) {}

    public function handle(Seller $seller, int $categoryId, User $by): void
    {
        $old = $seller->category_id === null ? null : (int) $seller->category_id;

        if ($old === $categoryId) {
            return;
        }

        $category = Category::query()
            ->roots()
            ->active()
            ->whereNotNull('business_type')
            ->find($categoryId);

        if ($category === null) {
            throw new SellerCategoryBlockedException(
                'Choose an active marketplace category.', self::FIELD,
            );
        }

        if ($seller->items()->exists()) {
            throw new SellerCategoryBlockedException(
                'This store already has products or services, so its marketplace category cannot change.', self::FIELD,
            );
        }

        $type = SellerItemKinds::type($seller);

        if ($type->itemKind() === null && $category->business_type !== $type) {
            throw new SellerCategoryBlockedException(
                'This is a '.mb_strtolower($type->label()).' store, so it can only move to another '.$type->label().' category.', self::FIELD,
            );
        }

        DB::transaction(function () use ($seller, $category, $old, $by): void {
            $seller->forceFill(['category_id' => $category->id])->save();

            $this->record->handle((int) $seller->id, SellerEvent::MarketplaceCategoriesChanged, $by, null, [
                'category' => [
                    'old' => $old === null ? null : Category::query()->whereKey($old)->value('name'),
                    'new' => $category->name,
                ],
            ]);
        });
    }
}
