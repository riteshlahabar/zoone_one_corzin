<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\BusinessType;
use App\Enums\ItemKind;
use App\Enums\ServicePriceType;
use App\Models\BookingQuestion;
use App\Models\Category;
use App\Models\Item;
use App\Models\Review;
use App\Models\Seller;
use App\Repositories\Concerns\MatchesSearchWords;
use App\Repositories\Contracts\ProviderSlotRepositoryContract;
use App\Repositories\Contracts\ServiceRepositoryContract;
use App\Support\IstDate;
use App\Support\Money;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

final class ServiceRepository implements ServiceRepositoryContract
{
    use MatchesSearchWords;

    public function serviceCategories(): Collection
    {
        return Category::query()
            ->active()
            ->roots()
            ->ofBusinessType(BusinessType::Service)
            ->ordered()
            ->get();
    }

    public function findServiceCategory(string $slug): ?Category
    {
        return Category::query()
            ->liveBranch()
            ->where('slug', $slug)
            ->ofBusinessType(BusinessType::Service)
            ->first();
    }

    public function serviceDirectoryQuery(array $filters = [], string $sort = 'recommended'): Builder
    {
        $shopRating = fn (string $average): Builder => Review::query()->published()
            ->selectRaw($average)
            ->whereColumn('reviews.seller_id', 'items.seller_id');

        $query = Item::query()
            ->where(fn (Builder $item) => $this->bookableService($item, $filters['category_ids'] ?? []))
            ->with([
                'category:id,name',
                'seller:'.implode(',', SellerRepository::PUBLIC_COLUMNS),
                ...array_map(fn (string $hours): string => 'seller.'.$hours, SellerRepository::HOURS),
            ]);

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $this->whereEveryWord($query, $search, ['items.name'], fn (Builder $any, Closure $match) => $any
                ->orWhereHas('seller', fn (Builder $seller) => $seller->where(fn (Builder $name) => $match($name, 'sellers.store_name'))));
        }

        if (isset($filters['store_ids'])) {
            $query->whereIn('items.seller_id', $filters['store_ids']);
        }

        if (($filters['min_rating'] ?? 0) > 0) {
            // In whole tenths of a star, as TopRatedStoreRepository compares them.
            $query->where($shopRating('avg(rating) * 10'), '>=', (int) round($filters['min_rating'] * 10));
        }

        foreach (['min_price_paise' => '>=', 'max_price_paise' => '<='] as $key => $operator) {
            if (($filters[$key] ?? 0) > 0) {
                // The card of a service on quotation shows no price to compare.
                $query->where('items.price_type', '!=', ServicePriceType::Quotation->value)
                    ->where('items.selling_price', $operator, Money::fromPaise((int) $filters[$key])->toDecimal());
            }
        }

        if (($filters['today'] ?? false) === true) {
            $query->whereHas('seller', fn (Builder $seller) => $seller->where('sellers.is_open', true)
                ->whereExists(app(ProviderSlotRepositoryContract::class)
                    ->openOnQuery(IstDate::today()->format('Y-m-d'), IstDate::today()->isoWeekday())
                    ->whereColumn('provider_slots.seller_id', 'sellers.id')));
        }

        $query = match ($sort) {
            'rating' => $query->orderByDesc($shopRating('avg(rating)')),
            'price_asc' => $query->orderBy('items.selling_price'),
            'price_desc' => $query->orderByDesc('items.selling_price'),
            default => $query->orderByDesc($shopRating('avg(rating)'))
                ->orderBy(Seller::query()->select('store_name')->whereColumn('sellers.id', 'items.seller_id'))
                ->orderBy('items.name'),
        };

        // Equal rows keep their order, so no service is on two pages or on none.
        return $query->orderBy('items.id');
    }

    public function publicServicesQuery(): Builder
    {
        return Item::query()->where(fn (Builder $item) => $this->bookableService($item));
    }

    public function findPublicService(int $id): ?Item
    {
        return $this->publicServicesQuery()
            ->whereKey($id)
            ->with([
                'packages' => fn (HasMany $packages) => $this->bookablePackage($packages),
                'images',
                'seller',
                'category.parent',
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

    public function othersOfShop(Item $service): Collection
    {
        return $this->ofShop((int) $service->seller_id)->whereKeyNot($service->id)->orderBy('name')->get();
    }

    public function findInShop(int $sellerId, array $ids): Collection
    {
        return $this->ofShop($sellerId)->whereKey($ids)->get()->keyBy('id');
    }

    private function ofShop(int $sellerId): Builder
    {
        return $this->publicServicesQuery()->forSeller($sellerId)
            ->with(['packages' => fn (HasMany $packages) => $this->bookablePackage($packages)]);
    }

    public function servicesForSellers(array $sellerIds): array
    {
        if ($sellerIds === []) {
            return [];
        }

        return Item::query()
            ->whereIn('seller_id', $sellerIds)
            ->where(fn (Builder $item) => $this->bookableService($item))
            ->orderBy('name')
            ->get(['id', 'seller_id', 'kind', 'name', 'image_path', 'price_type', 'selling_price', 'original_price'])
            ->groupBy('seller_id')
            ->map(fn (Collection $services): array => $services->all())
            ->all();
    }

    public function bookableAmong(array $ids): array
    {
        return $ids === [] ? [] : array_map(intval(...), $this->publicServicesQuery()->whereKey($ids)->pluck('id')->all());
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

    public function longestPackage(int $sellerId): ?Item
    {
        return Item::query()
            ->forSeller($sellerId)
            ->where(fn (Builder $package) => $this->bookablePackage($package))
            ->whereHas('parent', fn (Builder $service) => $this->bookableService($service))
            ->with('parent:id,name')
            ->orderByDesc('duration_max_minutes')
            ->first();
    }

    public function findOwnedService(int $id, int $sellerId): ?Item
    {
        return Item::query()
            ->forSeller($sellerId)
            ->whereNull('parent_item_id')
            ->with('packages')
            ->find($id);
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
     * An offered() root item of kind service ("Taking bookings" on), in an
     * active category under the Services or Both super-category, from an
     * approved store, with at least one bookable package.
     *
     * @param  list<int>  $categoryIds
     */
    private function bookableService(Builder $item, array $categoryIds = []): void
    {
        $item->offered()
            ->where('items.kind', ItemKind::Service->value)
            ->whereHas('category', function (Builder $category): void {
                $category->liveBranch()->ofBusinessType(BusinessType::Service);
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
}
