<?php

declare(strict_types=1);

namespace App\Models;

use App\Actions\Seller\SeedWeeklyHoursAction;
use App\Enums\BusinessType;
use App\Enums\DeliveryType;
use App\Enums\RevenueModel;
use App\Enums\SellerStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Concerns\HasSalesCoverage;
use App\Models\Concerns\StoresRupees;
use App\Support\IstDate;
use App\Support\KycRequirement;
use App\Support\Money;
use App\Support\StoreImagePath;
use App\Support\StoreShopPhoto;
use App\Support\SubscriptionGate;
use App\Support\TradingHours;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A store. Only an approved seller may trade; status changes go through
 * app/Actions/Seller, never through a mass assignment on this model.
 */
#[Fillable([
    'user_id', 'seller_account_id', 'category_id', 'store_name', 'slug',
    'phone', 'email', 'fssai',
    'address_line', 'address_line_2', 'landmark', 'city', 'state', 'pincode', 'lat', 'lng',
    'zone_radius_km', 'delivery_type', 'is_open', 'prep_minutes', 'description',
    'logo_path', 'cover_path',
    'min_order_paise', 'delivery_fee_paise', 'return_policy',
])]
class Seller extends Model
{
    use StoresRupees;

    /** Paise attributes and the DECIMAL rupee columns they are stored in. */
    protected const RUPEE_COLUMNS = [
        'gmv_paise' => 'gmv_rupees',
        'commission_paise' => 'commission_rupees',
        'payout_paise' => 'payout_rupees',
        'from_price_paise' => 'from_price_rupees',
        'min_order_paise' => 'min_order',
        'delivery_fee_paise' => 'delivery_fee',
    ];

    use HasSalesCoverage;

    /**
     * A new store is Pending before it ever reaches the database. The column
     * default alone is not enough: it is not read back onto a created model,
     * which would leave status null until the row is refreshed.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'revenue_model' => RevenueModel::class,
            'status' => SellerStatus::class,
            'delivery_type' => DeliveryType::class,
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
            'zone_radius_km' => 'decimal:2',
            'is_open' => 'boolean',
            'covers_all_india' => 'boolean',
            'is_published' => 'boolean',
            'prep_minutes' => 'integer',
            'min_order' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'approved_at' => 'datetime',
            'status_changed_at' => 'datetime',
            'last_active_at' => 'datetime',
        ];
    }

    /** Every new store starts with the default seven-day week, so it is never hourless. */
    protected static function booted(): void
    {
        // Every store belongs to its owner's seller account; one is opened the
        // first time a user has a store, so no caller can leave a store without one.
        static::creating(function (Seller $seller): void {
            $seller->seller_account_id ??= SellerAccount::query()->firstOrCreate(['user_id' => $seller->user_id])->id;
        });
        static::created(fn (Seller $seller) => app(SeedWeeklyHoursAction::class)->handle($seller));
    }

    /** The seller account this store belongs to: login, KYC, GSTIN and bank account. */
    public function account(): BelongsTo
    {
        return $this->belongsTo(SellerAccount::class, 'seller_account_id');
    }

    /** Further marketplace categories of the same business type the store may sell in (#45). */
    public function extraCategories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'seller_categories');
    }

    /** @return list<int> The main marketplace category first, then the further ones. */
    public function marketplaceCategoryIds(): array
    {
        return array_values(array_unique(array_filter([
            $this->category_id === null ? null : (int) $this->category_id,
            ...$this->extraCategories()->pluck('categories.id')->map(fn ($id) => (int) $id)->all(),
        ])));
    }

    /** The account's GSTIN: one per seller, shared by its stores. */
    protected function gstin(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->account?->gstin);
    }

    protected function kycBackSidesWaived(): Attribute
    {
        return Attribute::get(fn (): bool => (bool) $this->account?->kyc_back_sides_waived);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** The one marketplace category this store sells in. */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** The account's KYC documents: submitted once, shared by every store of the account. */
    public function documents(): HasMany
    {
        // KYC papers of the account; a store's own FSSAI document is apart.
        return $this->hasMany(SellerDocument::class, 'seller_account_id', 'seller_account_id')->whereNull('seller_documents.seller_id');
    }

    /** Requirements 5.6–5.8: this food store's FSSAI document, optional, reviewed by admin. */
    public function fssaiDocument(): HasOne
    {
        return $this->hasOne(SellerDocument::class, 'seller_id')->latestOfMany();
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    public function commissionSlabs(): HasMany
    {
        return $this->hasMany(CommissionSlab::class);
    }

    /**
     * Every order against this store. Read through this relation only to ask a
     * question *about* the store — which stores still have something to settle,
     * for instance. A screen listing orders goes through OrderRepository, where
     * the scoping rules for each surface are written down.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Plan periods and requests. Read through SubscriptionRepository. */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(SellerSubscription::class);
    }

    /** The period covering now, if any — eager-loaded by the seller report. */
    public function runningSubscription(): HasOne
    {
        return $this->hasOne(SellerSubscription::class)
            ->where('status', SubscriptionStatus::Active->value)
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>', now())
            ->orderByDesc('ends_at');
    }

    public function statusChangedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'status_changed_by');
    }

    /** The store's own minimum order; none means no minimum. */
    public function minOrder(): Money
    {
        return Money::fromPaise((int) ($this->min_order_paise ?? 0));
    }

    /** What the store sells, from its marketplace category (decision #49). */
    public function businessType(): ?BusinessType
    {
        return $this->category?->businessType();
    }

    /**
     * What this store charges to deliver. Zero means it delivers free; the
     * figure is ignored on a pickup order, which DeliveryFeeCalculator decides.
     */
    public function deliveryFee(): Money
    {
        return Money::fromPaise((int) $this->delivery_fee_paise);
    }

    /**
     * Whether a customer may choose this fulfilment at this store. Both is not
     * a choice — it is what the store offers, not how one order is fulfilled.
     */
    public function offers(DeliveryType $deliveryType): bool
    {
        return match ($deliveryType) {
            DeliveryType::Seller => $this->delivery_type->allowsDelivery(),
            DeliveryType::Pickup => $this->delivery_type->allowsPickup(),
            DeliveryType::Both => false,
        };
    }

    /** Seven rows, Monday first. Written by UpdateStoreTimingsAction. */
    public function weeklyHours(): HasMany
    {
        return $this->hasMany(SellerWeeklyHour::class)->orderBy('weekday');
    }

    /** Holidays from yesterday on — all that "open now" can ever need. */
    public function upcomingHolidays(): HasMany
    {
        return $this->hasMany(SellerHoliday::class)
            ->whereDate('closed_on', '>=', IstDate::today()->subDay()->format('Y-m-d'))
            ->orderBy('closed_on');
    }

    /** Weekly hours and holidays read against the IST clock. */
    public function tradingHours(): TradingHours
    {
        return new TradingHours(
            $this->weeklyHours,
            $this->upcomingHolidays->map(fn (SellerHoliday $h): string => $h->closed_on->format('Y-m-d'))->all(),
            IstDate::now(),
        );
    }

    /** Status, the manual shutter, then weekly hours and holidays (IST). */
    public function isOpenNow(): bool
    {
        return $this->is_open
            && $this->status->canTrade()
            && $this->tradingHours()->isOpen();
    }

    public function logoUrl(): ?string
    {
        return StoreImagePath::url($this->logo_path, (int) $this->getKey());
    }

    /** The Storefront cover, else the KYC shop photograph (placeholder when neither exists). */
    public function coverUrl(): ?string
    {
        return StoreImagePath::url($this->cover_path, (int) $this->getKey())
            ?? StoreShopPhoto::url((int) $this->getKey());
    }

    /** Whole days since the owner last opened the seller panel; null if never. */
    protected function idleDays(): Attribute
    {
        return Attribute::get(fn (): ?int => $this->last_active_at === null
            ? null
            : (int) floor($this->last_active_at->diffInDays(IstDate::now())));
    }

    /** When the nightly sweep will deactivate this store if the owner stays away. */
    protected function inactivityDueAt(): Attribute
    {
        return Attribute::get(fn () => $this->last_active_at?->copy()
            ->addDays((int) config('seller.inactivity.days')));
    }

    /** Who made the last status decision: an admin's name, or the scheduler. */
    protected function statusChangedByLabel(): Attribute
    {
        return Attribute::get(fn (): string => $this->statusChangedBy?->name ?? 'System (inactivity sweep)');
    }

    /** Any KYC document still unverified, or none uploaded at all. */
    public function hasPendingKyc(): bool
    {
        return $this->documents()->whereNull('verified_at')->exists()
            || ! $this->documents()->exists();
    }

    #[Scope]
    protected function approved(Builder $query): void
    {
        $query->where('status', SellerStatus::Approved->value);
    }

    /**
     * The storefront's "may sell": approved AND every compulsory KYC paper
     * verified. The KYC half is KycRequirement's own rule, as a constraint.
     */
    #[Scope]
    protected function trading(Builder $query): void
    {
        // Customers see a store only when it is approved, its seller account is
        // approved, and the seller has published it (store-level publishing).
        $query->where('sellers.status', SellerStatus::Approved->value)
            ->where('sellers.is_published', true)
            ->whereHas('account', fn (Builder $account) => $account->where('status', SellerStatus::Approved->value));

        app(KycRequirement::class)->constrainToMet($query);

        // A store without a running plan is hidden once plans are offered.
        // Read through the gate so "offered" has one definition.
        app(SubscriptionGate::class)->constrainToSelling($query);
    }

    #[Scope]
    protected function status(Builder $query, SellerStatus $status): void
    {
        $query->where('status', $status->value);
    }

    /** Stores whose marketplace category has this business type. */
    #[Scope]
    protected function ofBusinessType(Builder $query, BusinessType $type): void
    {
        $query->whereHas('category', fn (Builder $c) => $c->ofBusinessType($type));
    }

    /**
     * Stores whose pin sits inside a square of `$km` around a point — the
     * nearby map's SQL half; Haversine trims the corners in PHP. A degree of
     * longitude shrinks with cos(latitude), so that span is widened.
     */
    #[Scope]
    protected function withinBox(Builder $query, float $lat, float $lng, float $km): void
    {
        $latDelta = $km / 111.32;
        $cos = max(cos(deg2rad($lat)), 0.01); // floor: a bad row never divides by ~0
        $lngDelta = $km / (111.32 * $cos);

        $query->whereBetween('lat', [$lat - $latDelta, $lat + $latDelta])
            ->whereBetween('lng', [$lng - $lngDelta, $lng + $lngDelta]);
    }
}
