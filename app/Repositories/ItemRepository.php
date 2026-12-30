<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\ItemStatus;
use App\Enums\ProductType;
use App\Models\Category;
use App\Models\Item;
use App\Repositories\Concerns\ListsPublicItems;
use App\Repositories\Concerns\MatchesSearchWords;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Repositories\Contracts\ServingStoreRepositoryContract;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class ItemRepository implements ItemRepositoryContract
{
    use ListsPublicItems;
    use MatchesSearchWords;

    /**
     * "Which stores reach this pincode" has one owner, and this asks it rather
     * than reimplementing the zone maths — there must be exactly one answer,
     * or a product listing would show an item from a store the store directory
     * has already hidden. SellerRepository asks the same one.
     *
     * The contract, not the class: `CLAUDE.md` forbids naming a concrete
     * repository outside the provider that binds it.
     */
    public function __construct(
        private readonly ServingStoreRepositoryContract $servingStores,
    ) {}

    /** Admin catalog lists. Package tiers are not items and never list here. */
    public function query(): Builder
    {
        return Item::query()
            ->standalone()
            ->with([
                'seller:id,seller_account_id,is_published,store_name,category_id',
                'category:id,name,parent_id,business_type',
                // Stock and "on sale" are read from the options.
                'variants',
            ]);
    }

    /**
     * Scoped in the repository, not the screen: the seller catalog screens all
     * start here, so no list can forget the where clause that keeps one store's
     * items out of another's panel.
     */
    public function queryForSeller(int $sellerId): Builder
    {
        return Item::query()
            ->standalone()
            ->with(['category:id,name,parent_id,business_type', 'seller:id,seller_account_id,is_published,category_id', 'variants'])
            ->forSeller($sellerId);
    }

    public function find(int $id): ?Item
    {
        return Item::query()->find($id);
    }

    public function findPubliclyListed(int $id): ?Item
    {
        return $this->withPageDetails($this->publiclyListed())->find($id);
    }

    public function findForItemPage(int $id): ?Item
    {
        return $this->withPageDetails($this->ofTradingStores(Item::query()->onItemPage()))->find($id);
    }

    private function withPageDetails(Builder $items): Builder
    {
        return $items->with([
            'seller:id,seller_account_id,is_published,store_name,slug,city,status,pincode,is_open,prep_minutes,min_order,delivery_fee,delivery_type,return_policy,logo_path',
            'category:id,name,slug,parent_id,business_type',
            'category.parent:id,name,slug,business_type',
            'seller.weeklyHours', 'seller.upcomingHolidays',
        ]);
    }

    public function relatedPubliclyListed(Item $item, int $limit = 4, ?string $servesPincode = null): Collection
    {
        return $this->publiclyListed()
            // An item without a subcategory sits on the main category: its subcategories' items are related too.
            ->whereIn('category_id', Category::query()->select('id')->where('id', $item->category_id)->orWhere('parent_id', $item->category_id))
            ->whereKeyNot((int) $item->id)
            ->tap(fn (Builder $q) => $this->servedBy($q, $servesPincode))
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function publicListingQuery(
        array $categoryIds,
        ?int $minPaise = null,
        ?int $maxPaise = null,
        string $sort = 'recommended',
        ?string $servesPincode = null,
        ?string $search = null,
    ): Builder {
        $ids = array_values(array_unique(array_filter(array_map('intval', $categoryIds))));

        $query = $this->publiclyListed()
            ->with(['seller:id,seller_account_id,is_published,store_name,slug,city', 'category:id,name,slug'])
            // An empty branch must match nothing, not everything.
            ->whereIn('category_id', $ids === [] ? [0] : $ids)
            ->when($minPaise !== null, fn (Builder $q) => $q->where('selling_price', '>=', Money::fromPaise($minPaise)->toDecimal()))
            ->when($maxPaise !== null, fn (Builder $q) => $q->where('selling_price', '<=', Money::fromPaise($maxPaise)->toDecimal()))
            ->matchingSearch((string) $search)
            ->tap(fn (Builder $q) => $this->servedBy($q, $servesPincode));

        // The sort key is matched against the vocabulary, never interpolated:
        // `?sort=` arrives from the browser and must not reach orderBy().
        // Every branch ends on id so paging is stable across equal values.
        return match ($sort) {
            'price-asc' => $query->orderBy('selling_price')->orderBy('id'),
            'price-desc' => $query->orderByDesc('selling_price')->orderBy('id'),
            'newest' => $query->orderByDesc('created_at')->orderBy('id'),
            'name' => $query->orderBy('name')->orderBy('id'),
            default => $query->orderByDesc('created_at')->orderBy('id'),
        };
    }

    public function latestPubliclyListed(int $limit, ?string $servesPincode = null): Collection
    {
        return $this->publicProducts($servesPincode)->orderByDesc('id')->limit($limit)->get();
    }

    /**
     * One store's public shelf, for the store profile's paginated grid. Built
     * on publiclyListed(), so a store that stops trading empties its own shelf
     * without this method restating the rule.
     */
    public function publicShelfForSeller(int $sellerId, string $search = ''): Builder
    {
        // Grouped by subcategory, A to Z, so items of one subcategory
        // sit together on the profile.
        $shelf = Category::query()->select('name')
            ->whereColumn('categories.id', 'items.category_id');

        return $this->publiclyListed()
            ->with(['category:id,name,slug'])
            ->forSeller($sellerId)
            ->when(trim($search) !== '', fn (Builder $q) => $this->whereEveryWord($q, $search, ['items.name']))
            ->orderBy($shelf)
            ->orderBy('name')
            ->orderBy('id');
    }

    public function findForSeller(int $id, int $sellerId): ?Item
    {
        return Item::query()
            ->with(['category:id,name', 'statusChangedBy:id,name'])
            ->forSeller($sellerId)
            ->whereKey($id)
            ->first();
    }

    public function findForAdmin(int $id): ?Item
    {
        return Item::query()
            ->with([
                'seller:id,seller_account_id,is_published,store_name,status,category_id',
                'seller.category:id,name,parent_id,business_type',
                'category:id,name',
                'statusChangedBy:id,name',
            ])
            ->find($id);
    }

    public function skuTaken(string $sku, int $sellerId, ?int $ignoreId = null): bool
    {
        return Item::query()
            ->where('seller_id', $sellerId)
            // Case-insensitive on every database: "ab-1" and "AB-1" are one SKU.
            ->whereRaw('LOWER(sku) = ?', [mb_strtolower(trim($sku))])
            ->when($ignoreId !== null, fn (Builder $q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }

    public function slugExists(string $slug, int $sellerId, ?int $ignoreId = null): bool
    {
        return Item::query()
            ->where('slug', $slug)
            ->forSeller($sellerId)
            ->when($ignoreId !== null, fn (Builder $q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }

    public function namedInStore(int $sellerId, string $name): Collection
    {
        return Item::query()
            ->forSeller($sellerId)
            ->standalone()
            ->where('name', trim($name))
            ->get();
    }

    public function countsByStatus(): array
    {
        $counts = Item::query()
            ->standalone()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        $all = [];

        foreach (ItemStatus::cases() as $status) {
            $all[$status->value] = (int) ($counts[$status->value] ?? 0);
        }

        return $all;
    }

    public function sellableCountForSeller(int $sellerId): int
    {
        return Item::query()->forSeller($sellerId)->offered()->count();
    }

    public function countForSeller(int $sellerId): int
    {
        return Item::query()->standalone()->forSeller($sellerId)->count();
    }

    /**
     * A null stock_qty means "not counted", which is never low, so it is
     * excluded rather than read as zero. Emptiest first. Each option is its own
     * row; a Variable product's own row always says 0, so it never lists.
     */
    public function lowStockForSeller(int $sellerId, int $threshold, int $limit): Collection
    {
        return Item::query()
            ->forSeller($sellerId)
            ->where('product_type', '!=', ProductType::Variable->value)
            ->whereNotNull('stock_qty')
            ->where('stock_qty', '<=', $threshold)
            ->orderBy('stock_qty')
            ->orderBy('name')
            ->limit($limit)
            ->get(['id', 'seller_id', 'parent_item_id', 'name', 'unit_label', 'stock_qty']);
    }

    public function countWithStatus(ItemStatus $status): int
    {
        return Item::query()->standalone()->status($status)->count();
    }

    public function findMany(array $ids): Collection
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));

        return $ids === []
            ? new Collection
            : Item::query()->whereIn('id', $ids)->get();
    }

    public function idsOwnedBySeller(array $ids, int $sellerId): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        if ($ids === []) {
            return [];
        }

        // One query, and the database decides ownership — not the caller.
        return Item::query()
            ->forSeller($sellerId)
            ->whereIn('id', $ids)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }
}
