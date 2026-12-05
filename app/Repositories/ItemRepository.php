<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\ItemStatus;
use App\Models\Item;
use App\Repositories\Contracts\ItemRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class ItemRepository implements ItemRepositoryContract
{
    public function query(): Builder
    {
        return Item::query()
            ->with([
                'seller:id,store_name,super_category_id',
                'category:id,name,super_category_id',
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
            ->with(['category:id,name'])
            ->forSeller($sellerId);
    }

    public function find(int $id): ?Item
    {
        return Item::query()->find($id);
    }

    public function findPubliclyListed(int $id): ?Item
    {
        return $this->publiclyListed()
            ->with([
                'seller:id,store_name,slug,city,status,pincode,is_open,opens_at,closes_at,min_order_paise,delivery_fee_paise,delivery_type',
                'category:id,name,slug,parent_id,super_category_id',
                'category.superCategory:id,name,slug',
            ])
            ->whereKey($id)
            ->first();
    }

    public function relatedPubliclyListed(Item $item, int $limit = 4): Collection
    {
        return $this->publiclyListed()
            ->where('category_id', (int) $item->category_id)
            ->whereKeyNot((int) $item->id)
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function publicListingQuery(
        array $categoryIds,
        ?int $minPaise = null,
        ?int $maxPaise = null,
        string $sort = 'recommended',
    ): Builder {
        $ids = array_values(array_unique(array_filter(array_map('intval', $categoryIds))));

        $query = $this->publiclyListed()
            ->with(['seller:id,store_name,slug,city', 'category:id,name,slug'])
            // An empty branch must match nothing, not everything.
            ->whereIn('category_id', $ids === [] ? [0] : $ids)
            ->when($minPaise !== null, fn (Builder $q) => $q->where('price_paise', '>=', $minPaise))
            ->when($maxPaise !== null, fn (Builder $q) => $q->where('price_paise', '<=', $maxPaise));

        // The sort key is matched against the vocabulary, never interpolated:
        // `?sort=` arrives from the browser and must not reach orderBy().
        // Every branch ends on id so paging is stable across equal values.
        return match ($sort) {
            'price-asc' => $query->orderBy('price_paise')->orderBy('id'),
            'price-desc' => $query->orderByDesc('price_paise')->orderBy('id'),
            'newest' => $query->orderByDesc('created_at')->orderBy('id'),
            'name' => $query->orderBy('name')->orderBy('id'),
            default => $query->orderByDesc('created_at')->orderBy('id'),
        };
    }

    public function latestPubliclyListed(int $limit): Collection
    {
        return $this->publiclyListed()
            ->with(['seller:id,store_name', 'category:id,name'])
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * One store's public shelf, for the store profile's paginated grid. Built
     * on publiclyListed(), so a store that stops trading empties its own shelf
     * without this method restating the rule.
     */
    public function publicShelfForSeller(int $sellerId): Builder
    {
        return $this->publiclyListed()
            ->with(['category:id,name,slug'])
            ->forSeller($sellerId)
            ->orderBy('name')
            ->orderBy('id');
    }

    /**
     * The one definition of "a customer may see this": the item is on sale and
     * its store is approved. Written once so no storefront query can forget
     * half of it.
     */
    private function publiclyListed(): Builder
    {
        return Item::query()
            ->sellable()
            ->whereHas('seller', function (Builder $seller): void {
                $seller->approved();
            });
    }

    public function findForSeller(int $id, int $sellerId): ?Item
    {
        return Item::query()
            ->with(['category:id,name', 'statusChangedBy:id,name'])
            ->forSeller($sellerId)
            ->whereKey($id)
            ->first();
    }

    public function findForModeration(int $id): ?Item
    {
        return Item::query()
            ->with([
                'seller:id,store_name,status,super_category_id',
                'seller.superCategory:id,name',
                'category:id,name',
                'statusChangedBy:id,name',
            ])
            ->find($id);
    }

    public function slugExists(string $slug, int $sellerId, ?int $ignoreId = null): bool
    {
        return Item::query()
            ->where('slug', $slug)
            ->forSeller($sellerId)
            ->when($ignoreId !== null, fn (Builder $q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }

    public function findBySlug(int $sellerId, string $slug): ?Item
    {
        return Item::query()
            ->forSeller($sellerId)
            ->where('slug', $slug)
            ->first();
    }

    public function countsByStatus(): array
    {
        $counts = Item::query()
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

    public function pendingReviewCount(): int
    {
        return Item::query()->status(ItemStatus::PendingReview)->count();
    }

    public function sellableCountForSeller(int $sellerId): int
    {
        return Item::query()->forSeller($sellerId)->sellable()->count();
    }

    public function countForSeller(int $sellerId): int
    {
        return Item::query()->forSeller($sellerId)->count();
    }

    public function countWithStatus(ItemStatus $status): int
    {
        return Item::query()->status($status)->count();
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
