<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Enums\BusinessType;
use App\Enums\SellerEvent;
use App\Exceptions\SellerCategoryBlockedException;
use App\Models\Category;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Admin changes the one marketplace category a store sells in
 * (sellers.category_id). Recorded in the account history.
 *
 *  - Only an active marketplace (top-level) category of the store's own
 *    super-category.
 *  - Refused while the store has any products or services: each of them is
 *    filed under a subcategory of the current category.
 *  - A lodging store stays in lodging: its rooms and stays are not items, so
 *    the rule above would not see them.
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

        if ($seller->businessType() === BusinessType::Lodging && $category->business_type !== BusinessType::Lodging) {
            throw new SellerCategoryBlockedException(
                'This is a lodging store, so it can only move to another Lodging category.', self::FIELD,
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
