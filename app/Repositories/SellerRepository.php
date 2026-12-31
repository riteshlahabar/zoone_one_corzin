<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\BusinessType;
use App\Enums\DeliveryType;
use App\Enums\RevenueModel;
use App\Enums\SellerStatus;
use App\Models\CommissionSlab;
use App\Models\Seller;
use App\Models\SellerAccount;
use App\Repositories\Concerns\FiltersOpenRightNow;
use App\Repositories\Concerns\MatchesSearchWords;
use App\Repositories\Contracts\CommissionRepositoryContract;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Repositories\Contracts\ServingStoreRepositoryContract;
use App\Support\BusinessName;
use App\Support\IstDate;
use App\Support\Pincode;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class SellerRepository implements SellerRepositoryContract
{
    use FiltersOpenRightNow;
    use MatchesSearchWords;

    /** What Seller::isOpenNow() reads, eager-loaded so a card grid is not N+1. */
    public const HOURS = ['weeklyHours', 'upcomingHolidays'];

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
        'id', 'category_id', 'store_name', 'slug', 'status',
        'phone', 'email', 'address_line', 'address_line_2', 'landmark', 'district', 'city', 'state', 'pincode',
        'lat', 'lng', 'zone_radius_km', 'covers_all_india', 'delivery_type',
        'is_open', 'prep_minutes', 'description', 'facilities', 'logo_path', 'cover_path',
        'min_order', 'delivery_fee', 'approved_at',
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
        'delivery_fee' => ['delivery_fee', 'asc'],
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
            ->with(['owner:id,name,email,phone', 'category:id,name,parent_id,business_type'])
            // Point 61: how many stores the same account runs.
            ->addSelect(['stores_count' => Seller::query()->from('sellers as same_owner')
                ->selectRaw('count(*)')->whereColumn('same_owner.user_id', 'sellers.user_id')])
            ->withCount([
                'subscriptions as running_subscriptions_count' => fn (Builder $q) => $q->runningAt(now()),
                'documents' => fn (Builder $q) => $q->asked(),
                'documents as unverified_documents_count' => fn (Builder $q) => $q->asked()->whereNull('verified_at'),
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
                'category:id,name,parent_id,business_type',
                'documents',
                'statusChangedBy:id,name',
            ])
            ->find($id);
    }

    public function publiclyListedStores(int $limit, ?string $servesPincode = null): Collection
    {
        return Seller::query()
            ->trading()
            ->select(self::PUBLIC_COLUMNS)
            ->with(['category:id,name,parent_id,business_type', ...self::HOURS])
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
     * @param  array{search?: ?string, business_type?: ?string, category_id?: ?int, fulfilment?: ?string, open_now?: bool, serves_pincode?: ?string}  $filters
     */
    public function publiclyListedQuery(array $filters = [], string $sort = 'name'): Builder
    {
        [$column, $direction] = self::PUBLIC_SORTS[$sort] ?? self::PUBLIC_SORTS['name'];

        $search = trim((string) ($filters['search'] ?? ''));
        $type = BusinessType::tryFrom((string) ($filters['business_type'] ?? ''));
        $fulfilment = (string) ($filters['fulfilment'] ?? '');

        return Seller::query()
            ->trading()
            ->select(self::PUBLIC_COLUMNS)
            ->with(['category:id,name,parent_id,business_type', ...self::HOURS])
            ->when($search !== '', fn (Builder $q) => $this->whereEveryWord($q, $search, ['store_name', 'city', 'pincode'],
                fn (Builder $any, Closure $match) => $any->orWhereHas('category', fn (Builder $c) => $c->where(fn (Builder $name) => $match($name, 'categories.name')))))
            ->when($type !== null, fn (Builder $q) => $q->whereHas('category', fn (Builder $c) => $c->shownUnder($type)))
            // A store is in its main category and in its further ones.
            ->when($filters['category_id'] ?? null, fn (Builder $q, int $id) => $q->where(fn (Builder $in) => $in->where('category_id', $id)
                ->orWhereHas('extraCategories', fn (Builder $extra) => $extra->whereKey($id))))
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
            // A lodge, a petrol pump or a trader neither delivers nor hands over an order, whatever its column holds.
            ->when(in_array($fulfilment, ['delivery', 'pickup'], true), fn (Builder $q) => $q->whereDoesntHave('category', function (Builder $c): void {
                $c->where(function (Builder $any): void {
                    foreach (BusinessType::cases() as $listed) {
                        if ($listed->itemKind() === null) {
                            $any->orWhere(fn (Builder $category) => $category->ofBusinessType($listed));
                        }
                    }
                });
            }))
            ->when((bool) ($filters['open_now'] ?? false), fn (Builder $q) => $this->openRightNow($q, IstDate::now()))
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
            ->with(['category:id,name,parent_id,business_type', ...self::HOURS])
            ->whereKey($id)
            ->first();
    }

    /** @return array<string, string> sort key => label, for a storefront sort box. */
    public function publicSortOptions(): array
    {
        return [
            'name' => 'Store name (A to Z)',
            'newest' => 'Newest on '.BusinessName::current(),
            'delivery_fee' => 'Lowest delivery fee',
        ];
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

    /** Seller accounts waiting for their KYC decision (multiple stores: approval is per account). */
    public function pendingKycCount(): int
    {
        return SellerAccount::query()->awaitingApproval()->count();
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

    /**
     * Points 76–77: the commission that applies, in order — the store's own
     * override, the marketplace category's commission, the business type's
     * default, the platform default. A 0 % slab is a real rate, never "missing".
     * $categoryId is the marketplace (top-level) category of the line; without
     * one, the store's main category.
     */
    public function effectiveCommissionSlab(Seller $seller, ?int $categoryId = null): ?CommissionSlab
    {
        return $this->commissionWithSource($seller, $categoryId)['slab'];
    }

    /**
     * Point 77: the rate and its source for each marketplace category the
     * store sells in (main category first, then its extra categories).
     *
     * @return list<array{category: string, slab: ?CommissionSlab, source: string, label: string}>
     */
    public function commissionByCategory(Seller $seller): array
    {
        // business_type is what finds the business type's slab: without it the platform default is shown.
        $seller->loadMissing(['category:id,name,parent_id,business_type', 'extraCategories:id,name,parent_id,business_type']);

        return collect([$seller->category, ...$seller->extraCategories])->filter()->unique('id')->values()
            ->map(function ($category) use ($seller): array {
                $marketplaceId = (int) ($category->parent_id ?? $category->id);
                ['slab' => $slab, 'source' => $source] = $this->commissionWithSource($seller, $marketplaceId);

                return [
                    'category' => (string) $category->name,
                    'slab' => $slab,
                    'source' => $source,
                    'label' => $slab === null ? 'Not set' : $slab->ratePercent().($slab->flatFee()->isZero() ? '' : ' + '.$slab->flatFee()->format()).' ('.$source.')',
                ];
            })->all();
    }

    /** @return array{slab: ?CommissionSlab, source: string} */
    public function commissionWithSource(Seller $seller, ?int $categoryId = null): array
    {
        $commissions = app(CommissionRepositoryContract::class);

        // Requirement 6.2 A: a Subscription-only store pays 0% commission. The
        // slab is not saved; order lines then carry no slab id and 0 bps.
        $model = array_key_exists('revenue_model', $seller->getAttributes())
            ? $seller->revenue_model
            : Seller::query()->whereKey($seller->id)->first(['id', 'revenue_model'])?->revenue_model;

        if ($model === RevenueModel::SubscriptionOnly) {
            return ['slab' => new CommissionSlab(['name' => 'Subscription only', 'rate_bps' => 0, 'flat_fee_paise' => 0]), 'source' => 'Subscription only (0%)'];
        }

        $own = CommissionSlab::query()
            ->where('seller_id', $seller->id)
            ->effectiveOn(IstDate::today())
            ->orderByDesc('effective_from')
            ->first();

        if ($own !== null) {
            return ['slab' => $own, 'source' => 'Store override'];
        }

        $categoryId ??= $seller->category_id === null ? null : (int) $seller->category_id;
        $category = $categoryId === null ? null : $commissions->forCategory($categoryId);

        if ($category !== null) {
            return ['slab' => $category, 'source' => 'Category commission'];
        }

        $shared = $commissions->sharedDefault($seller->businessType());

        return ['slab' => $shared, 'source' => $shared?->business_type !== null ? $shared->business_type->label().' default' : 'Platform default'];
    }
}
