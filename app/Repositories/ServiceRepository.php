<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\ItemKind;
use App\Enums\ItemStatus;
use App\Enums\SuperCategoryType;
use App\Models\BookingQuestion;
use App\Models\Category;
use App\Models\Item;
use App\Models\Review;
use App\Models\Seller;
use App\Repositories\Contracts\ServiceRepositoryContract;
use App\Support\IstDate;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

final class ServiceRepository implements ServiceRepositoryContract
{
    public function serviceCategories(): Collection
    {
        return Category::query()
            ->active()
            ->roots()
            ->whereHas('superCategory', fn (Builder $sc) => $this->inServiceVertical($sc))
            ->ordered()
            ->get();
    }

    public function findServiceCategory(string $slug): ?Category
    {
        return Category::query()
            ->active()
            ->where('slug', $slug)
            ->whereHas('superCategory', fn (Builder $sc) => $this->inServiceVertical($sc))
            ->first();
    }

    public function providerDirectoryQuery(array $filters = [], string $sort = 'recommended'): Builder
    {
        $categoryIds = $filters['category_ids'] ?? [];

        $query = Seller::query()
            ->select('sellers.*')
            ->trading()
            ->whereHas('items', fn (Builder $item) => $this->bookableService($item, $categoryIds))
            ->addSelect([
                'from_price_rupees' => $this->fromPriceSubquery($categoryIds),
                'rating_average' => Review::query()->published()
                    ->selectRaw('avg(rating)')
                    ->whereColumn('reviews.seller_id', 'sellers.id'),
            ]);

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(fn (Builder $q) => $q->where('sellers.store_name', 'like', $like)
                ->orWhereHas('items', function (Builder $item) use ($categoryIds, $like): void {
                    $this->bookableService($item, $categoryIds);
                    $item->where('items.name', 'like', $like);
                }));
        }

        if (isset($filters['store_ids'])) {
            $query->whereIn('sellers.id', $filters['store_ids']);
        }

        if (($filters['min_rating'] ?? 0) > 0) {
            $query->where(
                Review::query()->published()->selectRaw('avg(rating)')->whereColumn('reviews.seller_id', 'sellers.id'),
                '>=',
                (float) $filters['min_rating'],
            );
        }

        foreach (['min_price_paise' => '>=', 'max_price_paise' => '<='] as $key => $operator) {
            if (($filters[$key] ?? 0) > 0) {
                $query->where($this->fromPriceSubquery($categoryIds), $operator, Money::fromPaise((int) $filters[$key])->toDecimal());
            }
        }

        if (($filters['today'] ?? false) === true) {
            $query->where('sellers.is_open', true)
                ->whereExists(function ($slots): void {
                    $slots->selectRaw('1')->from('provider_slots')
                        ->whereColumn('provider_slots.seller_id', 'sellers.id')
                        ->where('provider_slots.weekday', IstDate::now()->isoWeekday());
                });
        }

        return match ($sort) {
            'rating' => $query->orderByDesc('rating_average')->orderBy('sellers.id'),
            'price_asc' => $query->orderBy('from_price_rupees')->orderBy('sellers.id'),
            'price_desc' => $query->orderByDesc('from_price_rupees')->orderBy('sellers.id'),
            default => $query->orderByDesc('rating_average')->orderBy('sellers.store_name')->orderBy('sellers.id'),
        };
    }

    public function findPublicService(int $id): ?Item
    {
        return Item::query()
            ->whereKey($id)
            ->where(fn (Builder $item) => $this->bookableService($item))
            ->with([
                'packages' => fn (HasMany $packages) => $this->bookablePackage($packages),
                'images',
                'seller',
                'category.superCategory',
            ])
            ->first();
    }

    public function findBookablePackage(int $serviceId, int $packageId): ?Item
    {
        $service = $this->findPublicService($serviceId);

        $package = $service?->packages->firstWhere('id', $packageId);

        return $package?->setRelation('parent', $service);
    }

    public function relatedServices(Item $service, int $limit = 3): Collection
    {
        return Item::query()
            ->where(fn (Builder $item) => $this->bookableService($item, [(int) $service->category_id]))
            ->whereKeyNot($service->id)
            ->with(['packages' => fn (HasMany $packages) => $this->bookablePackage($packages), 'seller'])
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function servicesForSellers(array $sellerIds, array $categoryIds = []): array
    {
        if ($sellerIds === []) {
            return [];
        }

        $rows = Item::query()
            ->whereIn('seller_id', $sellerIds)
            ->where(fn (Builder $item) => $this->bookableService($item, $categoryIds))
            ->orderBy('name')
            ->get(['id', 'seller_id', 'name', 'image_path']);

        $bySeller = [];

        foreach ($rows as $row) {
            $bySeller[(int) $row->seller_id][] = ['id' => (int) $row->id, 'name' => (string) $row->name, 'image_path' => $row->image_path];
        }

        return $bySeller;
    }

    public function ownedServices(int $sellerId): Collection
    {
        return Item::query()
            ->forSeller($sellerId)
            ->whereNull('parent_item_id')
            ->with(['packages', 'category:id,name'])
            ->orderBy('name')
            ->get();
    }

    public function findOwnedService(int $id, int $sellerId): ?Item
    {
        return Item::query()
            ->forSeller($sellerId)
            ->whereNull('parent_item_id')
            ->with('packages')
            ->find($id);
    }

    public function recentReviewsForSeller(int $sellerId, int $limit = 3): Collection
    {
        return Review::query()
            ->where('seller_id', $sellerId)
            ->published()
            ->with('customer:id,name')
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function questionsForCategory(int $categoryId): Collection
    {
        // Questions are set on a marketplace category; a service filed under
        // one of its subcategories asks them too.
        $parentId = Category::query()->whereKey($categoryId)->value('parent_id');

        return BookingQuestion::query()
            ->whereIn('category_id', array_values(array_filter([$categoryId, $parentId === null ? null : (int) $parentId])))
            ->orderBy('position')
            ->orderBy('id')
            ->get();
    }

    /**
     * A sellable root item of kind service, in an active category under the
     * Services or Both super-category, from an approved store, with at least
     * one bookable package.
     *
     * @param  list<int>  $categoryIds
     */
    private function bookableService(Builder $item, array $categoryIds = []): void
    {
        $item->sellable()
            ->where('items.kind', ItemKind::Service->value)
            ->whereHas('category', function (Builder $category): void {
                $category->where('is_active', true)
                    ->whereHas('superCategory', fn (Builder $sc) => $this->inServiceVertical($sc));
            })
            ->whereHas('seller', fn (Builder $seller) => $seller->trading())
            ->whereHas('packages', fn (Builder $package) => $this->bookablePackage($package));

        if ($categoryIds !== []) {
            $item->whereIn('category_id', $this->withSubcategories($categoryIds));
        }
    }

    /**
     * A marketplace category stands for its subcategories too: services are
     * filed under subcategories (rules 11–12).
     *
     * @param  list<int>  $categoryIds
     * @return list<int>
     */
    private function withSubcategories(array $categoryIds): array
    {
        $children = Category::query()->whereIn('parent_id', $categoryIds)->pluck('id')->map(fn ($id): int => (int) $id)->all();

        return array_values(array_unique([...$categoryIds, ...$children]));
    }

    /**
     * In stock, not withdrawn, and carrying a max duration. No status test:
     * a package is moderated with its parent service, whose own status the
     * service query already checks.
     */
    private function bookablePackage(Builder|HasMany $package): void
    {
        $package->where('kind', ItemKind::Service->value)
            ->where('is_in_stock', true)
            ->where('is_stock_blocked', false)
            ->whereNotNull('duration_max_minutes');
    }

    private function inServiceVertical(Builder $superCategory): void
    {
        $superCategory->where('is_active', true)
            ->whereIn('type', [SuperCategoryType::Service->value, SuperCategoryType::Both->value]);
    }

    /** @param list<int> $categoryIds */
    private function fromPriceSubquery(array $categoryIds): Builder
    {
        $query = Item::query()
            ->from('items as pkg')
            ->join('items as svc', 'svc.id', '=', 'pkg.parent_item_id')
            ->selectRaw('min(pkg.selling_price)')
            // Quotation packages carry no price, so they never set "from".
            ->where('pkg.selling_price', '>', 0)
            ->whereColumn('svc.seller_id', 'sellers.id')
            ->where('svc.status', ItemStatus::Published->value)
            ->where('svc.kind', ItemKind::Service->value)
            ->where('pkg.kind', ItemKind::Service->value)
            ->where('svc.is_in_stock', true)
            ->where('svc.is_stock_blocked', false)
            ->where('pkg.is_in_stock', true)
            ->where('pkg.is_stock_blocked', false)
            ->whereNotNull('pkg.duration_max_minutes');

        if ($categoryIds !== []) {
            $query->whereIn('svc.category_id', $this->withSubcategories($categoryIds));
        }

        return $query;
    }
}
