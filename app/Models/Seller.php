<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DeliveryType;
use App\Enums\SellerStatus;
use App\Support\IstDate;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A store. Only an approved seller may trade; status changes go through
 * app/Actions/Seller, never through a mass assignment on this model.
 */
#[Fillable([
    'user_id', 'super_category_id', 'store_name', 'slug',
    'phone', 'email', 'gstin', 'fssai',
    'address_line', 'city', 'state', 'pincode', 'lat', 'lng', 'zone_radius_km',
    'delivery_type', 'opens_at', 'closes_at', 'is_open',
    'min_order_paise', 'delivery_fee_paise',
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
            'min_order_paise' => 'integer',
            'delivery_fee_paise' => 'integer',
            'approved_at' => 'datetime',
            'status_changed_at' => 'datetime',
        ];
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

    /** Manual toggle plus the IST trading window. Overnight windows are supported. */
    public function isOpenNow(): bool
    {
        if (! $this->is_open || ! $this->status->canTrade()) {
            return false;
        }

        $now = IstDate::now()->format('H:i:s');
        $opens = (string) $this->opens_at;
        $closes = (string) $this->closes_at;

        return $opens <= $closes
            ? $now >= $opens && $now <= $closes
            : $now >= $opens || $now <= $closes;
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
}
