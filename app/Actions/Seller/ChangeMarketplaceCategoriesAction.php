<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Enums\SellerEvent;
use App\Exceptions\SellerCategoryBlockedException;
use App\Models\Category;
use App\Models\Seller;
use App\Models\User;
use App\Repositories\Contracts\CatalogRepositoryContract;
use App\Repositories\Contracts\SellerCategoryRepositoryContract;
use Illuminate\Support\Facades\DB;

/**
 * The seller changes which admin categories their store sells in (the
 * category_seller pivot). No admin approval; recorded in the account history.
 *
 *  - Only existing, active admin categories of the store's own super-category
 *    may be added. A seller never creates an admin category.
 *  - At least one must remain.
 *  - One cannot be removed while the store's own categories link to it or
 *    its items use it.
 */
final class ChangeMarketplaceCategoriesAction
{
    public const FIELD = 'category_ids';

    public function __construct(
        private readonly SellerCategoryRepositoryContract $sellerCategories,
        private readonly CatalogRepositoryContract $catalog,
        private readonly RecordSellerEventAction $record,
    ) {}

    /**
     * @param  list<int>  $categoryIds  the complete new selection
     * @return array{added: list<int>, removed: list<int>}
     */
    public function handle(Seller $seller, array $categoryIds, User $by): array
    {
        $sellerId = (int) $seller->id;
        $wanted = array_values(array_unique(array_map('intval', $categoryIds)));
        $current = array_keys($this->sellerCategories->registeredCategoryOptions($sellerId));

        if ($wanted === []) {
            throw new SellerCategoryBlockedException('Keep at least one marketplace category.', self::FIELD);
        }

        $added = array_values(array_diff($wanted, $current));
        $removed = array_values(array_diff($current, $wanted));

        $this->assertAddable($seller, $added);
        $this->assertRemovable($sellerId, $removed);

        if ($added === [] && $removed === []) {
            return ['added' => [], 'removed' => []];
        }

        DB::transaction(function () use ($seller, $sellerId, $added, $removed, $by): void {
            $seller->categories()->attach($added);
            $seller->categories()->detach($removed);

            $this->record->handle($sellerId, SellerEvent::MarketplaceCategoriesChanged, $by, null, [
                'added' => $this->names($added),
                'removed' => $this->names($removed),
            ]);
        });

        return ['added' => $added, 'removed' => $removed];
    }

    /** @param  list<int>  $added */
    private function assertAddable(Seller $seller, array $added): void
    {
        $allowed = array_keys($this->catalog->activeCategoryOptions((int) $seller->super_category_id));

        if (array_diff($added, $allowed) !== []) {
            throw new SellerCategoryBlockedException(
                'Choose only active marketplace categories offered for your store type.', self::FIELD,
            );
        }
    }

    /** @param  list<int>  $removed */
    private function assertRemovable(int $sellerId, array $removed): void
    {
        $blocked = array_filter($removed, fn (int $id): bool => $this->sellerCategories->categoryInUse($sellerId, $id));

        if ($blocked !== []) {
            throw new SellerCategoryBlockedException(
                implode(', ', $this->names(array_values($blocked)))
                .' cannot be removed: your own categories or items still use it.',
                self::FIELD,
            );
        }
    }

    /**
     * @param  list<int>  $ids
     * @return list<string>
     */
    private function names(array $ids): array
    {
        return $ids === [] ? [] : Category::query()->whereKey($ids)->orderBy('name')->pluck('name')->all();
    }
}
