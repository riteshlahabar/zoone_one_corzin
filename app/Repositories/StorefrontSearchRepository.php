<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\BusinessType;
use App\Enums\ItemKind;
use App\Repositories\Concerns\ListsPublicItems;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Repositories\Contracts\ServiceRepositoryContract;
use App\Repositories\Contracts\ServingStoreRepositoryContract;
use App\Repositories\Contracts\StorefrontSearchRepositoryContract;
use App\Support\LikePattern;
use Illuminate\Database\Eloquent\Builder;

final class StorefrontSearchRepository implements StorefrontSearchRepositoryContract
{
    use ListsPublicItems;

    public function __construct(
        private readonly ServingStoreRepositoryContract $servingStores,
        private readonly ServiceRepositoryContract $services,
        private readonly SellerRepositoryContract $sellers,
    ) {}

    public function itemsQuery(BusinessType $type, string $term, ?string $servesPincode = null): Builder
    {
        $like = $this->like($term);

        return $this->publicItemsOf($type)
            ->with(['seller:id,store_name', 'category:id,name', 'variants'])
            ->where(fn (Builder $q) => $q->where('items.name', 'like', $like)
                ->orWhereHas('category', fn (Builder $category) => $this->categoryNamed($category, $like))
                ->orWhereHas('seller', fn (Builder $seller) => $seller->where('store_name', 'like', $like)))
            ->tap(fn (Builder $q) => $this->servedBy($q, $servesPincode))
            ->orderByRaw('case when items.name like ? then 0 else 1 end', [$like])
            ->orderBy('items.name')
            ->orderBy('items.id');
    }

    public function storesQuery(string $term, ?string $servesPincode = null): Builder
    {
        $like = $this->like($term);

        return $this->sellers->publiclyListedQuery(['serves_pincode' => $servesPincode])
            ->where(fn (Builder $q) => $q->where('store_name', 'like', $like)
                ->orWhere('city', 'like', $like)
                ->orWhere('pincode', 'like', $like)
                ->orWhereHas('category', fn (Builder $category) => $this->categoryNamed($category, $like)));
    }

    /** The rows the matching detail page would open. Food is told from products by its category's business type. */
    private function publicItemsOf(BusinessType $type): Builder
    {
        $food = fn (Builder $category) => $category->ofBusinessType(BusinessType::Food);

        return match ($type) {
            BusinessType::Service => $this->services->publicServicesQuery(),
            BusinessType::Food => $this->publiclyListed()->where('items.kind', ItemKind::Product->value)->whereHas('category', $food),
            BusinessType::Product => $this->publiclyListed()->where('items.kind', ItemKind::Product->value)->whereDoesntHave('category', $food),
        };
    }

    /** The category itself, or the marketplace category it sits under. */
    private function categoryNamed(Builder $category, string $like): Builder
    {
        return $category->where(fn (Builder $q) => $q->where('categories.name', 'like', $like)
            ->orWhereHas('parent', fn (Builder $parent) => $parent->where('name', 'like', $like)));
    }

    /** Always passed as a binding; the wildcards a shopper may type are escaped. */
    private function like(string $term): string
    {
        return LikePattern::contains($term);
    }
}
