<?php

declare(strict_types=1);

namespace App\Models;

use App\Actions\Seller\SeedWeeklyHoursAction;
use App\Enums\DeliveryType;
use App\Enums\SellerDocumentType;
use App\Enums\SellerStatus;
use App\Enums\SubscriptionStatus;
use App\Support\IstDate;
use App\Support\Money;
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
use Illuminate\Support\Facades\Storage;

/**
 * A store. Only an approved seller may trade; status changes go through
 * app/Actions/Seller, never through a mass assignment on this model.
 */
#[Fillable([
    'user_id', 'super_category_id', 'store_name', 'slug',
    'phone', 'email', 'gstin', 'fssai',
    'address_line', 'city', 'state', 'pincode', 'lat', 'lng', 'zone_radius_km',
    'delivery_type', 'is_open', 'prep_minutes', 'description',
    'logo_path', 'cover_path',
    'min_order_paise', 'delivery_fee_paise', 'return_policy',
])]
class Seller extends Model
{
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
            'status' => SellerStatus::class,
            'delivery_type' => DeliveryType::class,
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
            'zone_radius_km' => 'decimal:2',
            'is_open' => 'boolean',
            'prep_minutes' => 'integer',
            'min_order_paise' => 'integer',
            'delivery_fee_paise' => 'integer',
            'approved_at' => 'datetime',
            'status_changed_at' => 'datetime',
            'last_active_at' => 'datetime',
        ];
    }

    /** Every new store starts with the default seven-day week, so it is never hourless. */
    protected static function booted(): void
    {
        static::created(fn (Seller $seller) => app(SeedWeeklyHoursAction::class)->handle($seller));
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function superCategory(): BelongsTo
    {
        return $this->belongsTo(SuperCategory::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(SellerDocument::class);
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

    /** Falls back to the vertical's floor when the store sets none. */
    public function minOrder(): Money
    {
        return Money::fromPaise(
            (int) ($this->min_order_paise ?? $this->superCategory->min_order_paise ?? 0)
        );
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
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path ? Storage::disk('public')->url($this->cover_path) : null;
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
     * verified. Mirrors AppSupportKycRequirement::allowsTrading().
     */
    #[Scope]
    protected function trading(Builder $query): void
    {
        $query->where('status', SellerStatus::Approved->value);

        foreach (SellerDocumentType::required() as $type) {
            $query->whereHas('documents', fn (Builder $doc) => $doc
                ->where('type', $type->value)
                ->whereNotNull('verified_at'));
        }

        // A store without a running plan is hidden once plans are offered.
        // Read through the gate so "offered" has one definition.
        if (app(SubscriptionGate::class)->enforced()) {
            $query->whereHas('subscriptions', fn (Builder $plan) => $plan->runningAt(now()));
        }
    }

    #[Scope]
    protected function status(Builder $query, SellerStatus $status): void
    {
        $query->where('status', $status->value);
    }

    #[Scope]
    protected function inVertical(Builder $query, int $superCategoryId): void
    {
        $query->where('super_category_id', $superCategoryId);
    }

    /**
     * Stores whose pin sits inside a square of `$km` around a point. A square,
     * not a circle: `zone_radius_km` is a column, and arithmetic on it needs
     * raw SQL, which CLAUDE.md forbids — SellerRepository refines the corners
     * with Haversine. A degree of longitude shrinks with cos(latitude), so
     * the longitude span is widened by that factor.
     */
    #[Scope]
    protected function withinBox(Builder $query, float $lat, float $lng, float $km): void
    {
        $latDelta = $km / 111.32;

        // cos() of a high latitude approaches zero; the floor keeps the box
        // finite rather than letting a division blow up near the poles. India
        // never comes close, but a bad centroid row should not divide by ~0.
        $cos = max(cos(deg2rad($lat)), 0.01);
        $lngDelta = $km / (111.32 * $cos);

        $query->whereBetween('lat', [$lat - $latDelta, $lat + $latDelta])
            ->whereBetween('lng', [$lng - $lngDelta, $lng + $lngDelta]);
    }
}
