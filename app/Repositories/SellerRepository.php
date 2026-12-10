<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\DeliveryType;
use App\Enums\SellerStatus;
use App\Models\CommissionSlab;
use App\Models\Seller;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Repositories\Contracts\ServingStoreRepositoryContract;
use App\Support\IstDate;
use App\Support\Pincode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class SellerRepository implements SellerRepositoryContract
{
    /**
     * The only seller columns a customer-facing screen may read.
     *
     * KYC documents, commission slabs and payout figures live in other tables
     * and are never joined here. `gstin` and `fssai` are left out of the
     * select on purpose, so no storefront view can print a licence number by
     * accident; `status` stays in because Seller::isOpenNow() reads it.
     *
     * @var list<string>
     */
    public const PUBLIC_COLUMNS = [
        'id', 'super_category_id', 'store_name', 'slug', 'status',
        'phone', 'email', 'address_line', 'address_line_2', 'landmark', 'city', 'state', 'pincode',
        'lat', 'lng', 'zone_radius_km', 'covers_all_india', 'delivery_type',
        'opens_at', 'closes_at', 'is_open',
        'min_order_paise', 'delivery_fee_paise', 'approved_at',
    ];

    /**
     * Sort key => [column, direction]. A storefront may only name a key, so a
     * crafted query string can never reach orderBy() as a column name.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const PUBLIC_SORTS = [
        'name' => ['store_name', 'asc'],
        'newest' => ['approved_at', 'desc'],
        'delivery_fee' => ['delivery_fee_paise', 'asc'],
    ];

    /**
     * "Which stores reach this pincode" is one question with one answer, and
     * it lives in its own repository — ItemRepository asks the same one, so
     * the product listings and the store directory cannot disagree about a
     * store's reach.
     */
    public function __construct(
        private readonly ServingStoreRepositoryContract $servingStores,
    ) {}

    public function query(): Builder
    {
        return Seller::query()
            ->with(['owner:id,name,email', 'superCategory:id,name'])
            ->withCount([
                'documents',
                'documents as unverified_documents_count' => fn (Builder $q) => $q->whereNull('verified_at'),
            ]);
    }

    public function find(int $id): ?Seller
    {
        return Seller::query()->find($id);
    }

    public function findForReview(int $id): ?Seller
    {
        return Seller::query()
            ->with([
                'owner:id,name,email,phone',
                'superCategory:id,name,requires_prescription',
                'categories:id,name',
                'documents',
                'statusChangedBy:id,name',
            ])
            // Counted, not loaded: the review screen only says whether an override exists.
            ->withCount('commissionSlabs')
            ->find($id);
    }

    public function publiclyListedStores(int $limit, ?string $servesPincode = null): Collection
    {
        return Seller::query()
            ->trading()
            ->select(self::PUBLIC_COLUMNS)
            ->with('superCategory:id,name')
            ->when(
                Pincode::isValid((string) $servesPincode),
                fn (Builder $q) => $q->whereIn('id', $this->servingStores->idsServingPincode((string) $servesPincode))
            )
            ->orderBy('store_name')
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Stores a customer may see. APPROVED is the one status allowed to trade,
     * so nothing else is publicly listed — a pending, rejected or suspended
     * store cannot reach a storefront screen, by filter or by id.
     *
     * `serves_pincode` is the header's location rather than one of the
     * screen's own filters, which is why `clearFilters()` cannot drop it.
     *
     * @param  array{search?: ?string, super_category_id?: ?int, fulfilment?: ?string, open_now?: bool, serves_pincode?: ?string}  $filters
     */
    public function publiclyListedQuery(array $filters = [], string $sort = 'name'): Builder
    {
        [$column, $direction] = self::PUBLIC_SORTS[$sort] ?? self::PUBLIC_SORTS['name'];

        $search = trim((string) ($filters['search'] ?? ''));
        $vertical = (int) ($filters['super_category_id'] ?? 0);
        $fulfilment = (string) ($filters['fulfilment'] ?? '');

        return Seller::query()
            ->trading()
            ->select(self::PUBLIC_COLUMNS)
            ->with('superCategory:id,name,slug,min_order_paise')
            ->when($search !== '', fn (Builder $q) => $this->matchNameCityOrPincode($q, $search))
            ->when($vertical > 0, fn (Builder $q) => $q->inVertical($vertical))
            // Mirrors DeliveryType::allowsDelivery() / allowsPickup(), so a
            // store offering both stays in either list.
            ->when(
                $fulfilment === 'delivery',
                fn (Builder $q) => $q->where('delivery_type', '!=', DeliveryType::Pickup->value)
            )
            ->when(
                $fulfilment === 'pickup',
                fn (Builder $q) => $q->where('delivery_type', '!=', DeliveryType::Seller->value)
            )
            ->when((bool) ($filters['open_now'] ?? false), fn (Builder $q) => $this->openRightNow($q))
            ->when(
                Pincode::isValid((string) ($filters['serves_pincode'] ?? '')),
                fn (Builder $q) => $q->whereIn(
                    'id',
                    $this->servingStores->idsServingPincode((string) $filters['serves_pincode'])
                )
            )
            ->orderBy($column, $direction)
            ->orderBy('id');
    }

    /** One publicly listed store, or null. Never a row a customer may not see. */
    public function findPubliclyListed(int $id): ?Seller
    {
        return Seller::query()
            ->trading()
            ->select(self::PUBLIC_COLUMNS)
            ->with('superCategory:id,name,slug,min_order_paise')
            ->whereKey($id)
            ->first();
    }

    /** @return array<string, string> sort key => label, for a storefront sort box. */
    public function publicSortOptions(): array
    {
        return [
            'name' => 'Store name (A to Z)',
            'newest' => 'Newest on ZOONE ONE',
            'delivery_fee' => 'Lowest delivery fee',
        ];
    }

    /** Bound LIKE, never interpolated. Escapes the wildcards a shopper may type. */
    private function matchNameCityOrPincode(Builder $query, string $search): void
    {
        $term = '%'.addcslashes($search, '%_\\').'%';

        $query->where(function (Builder $q) use ($term): void {
            $q->where('store_name', 'like', $term)
                ->orWhere('city', 'like', $term)
                ->orWhere('pincode', 'like', $term);
        });
    }

    /**
     * The SQL form of Seller::isOpenNow(): the manual toggle plus the IST
     * trading window, overnight windows included.
     */
    private function openRightNow(Builder $query): void
    {
        $now = IstDate::now()->format('H:i:s');

        $query->where('is_open', true)
            ->where(function (Builder $window) use ($now): void {
                $window->where(function (Builder $sameDay) use ($now): void {
                    $sameDay->whereColumn('opens_at', '<=', 'closes_at')
                        ->where('opens_at', '<=', $now)
                        ->where('closes_at', '>=', $now);
                })->orWhere(function (Builder $overnight) use ($now): void {
                    $overnight->whereColumn('opens_at', '>', 'closes_at')
                        ->where(function (Builder $either) use ($now): void {
                            $either->where('opens_at', '<=', $now)
                                ->orWhere('closes_at', '>=', $now);
                        });
                });
            });
    }

    public function slugExists(string $slug, ?int $ignoreId = null): bool
    {
        return Seller::query()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn (Builder $q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }

    public function sellerOptions(): array
    {
        return Seller::query()
            ->orderBy('store_name')
            ->pluck('store_name', 'id')
            ->all();
    }

    public function countsByStatus(): array
    {
        $counts = Seller::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        $all = [];

        foreach (SellerStatus::cases() as $status) {
            $all[$status->value] = (int) ($counts[$status->value] ?? 0);
        }

        return $all;
    }

    public function pendingKycCount(): int
    {
        return Seller::query()
            ->status(SellerStatus::Pending)
            ->count();
    }

    public function countWithStatus(SellerStatus $status): int
    {
        return Seller::query()->status($status)->count();
    }

    public function commissionOverrides(Seller $seller): Collection
    {
        return CommissionSlab::query()
            ->where('seller_id', $seller->id)
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->get();
    }

    public function effectiveCommissionSlab(Seller $seller): ?CommissionSlab
    {
        $today = IstDate::today();

        return CommissionSlab::query()
            ->where('seller_id', $seller->id)
            ->effectiveOn($today)
            ->orderByDesc('effective_from')
            ->first()
            ?? $seller->superCategory?->defaultCommissionSlab;
    }

    public function latestRegistered(int $limit = 5): Collection
    {
        return Seller::query()
            ->with(['owner:id,name,email', 'superCategory:id,name'])
            ->latest('created_at')
            ->latest('id')
            ->limit($limit)
            ->get();
    }
}
