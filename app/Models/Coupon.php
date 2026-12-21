<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CouponAppliesTo;
use App\Enums\CouponType;
use App\Models\Concerns\StoresRupees;
use App\Support\IstDate;
use App\Support\Money;
use App\Support\OfferImagePath;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One store's coupon. Seller-funded: the discount comes out of the store's
 * share, never the platform's.
 *
 * used_count, blocked_at and blocked_by are absent from $fillable: the counter
 * moves only through RedeemCouponAction / ReleaseCouponRedemptionAction, and a
 * block only through the admin's Deactivate- and ReactivateCouponAction. image_path is
 * absent too: only SaveCouponImageAction writes it, so an import row or a
 * form value can never point it at a file.
 */
#[Fillable([
    'seller_id', 'code', 'title', 'type', 'applies_to', 'percent_off', 'max_discount_paise',
    'flat_off_paise', 'min_order_paise', 'starts_at', 'ends_at', 'usage_limit',
    'per_customer_limit', 'first_order_only', 'is_active',
])]
class Coupon extends Model
{
    use StoresRupees;

    /** Paise attributes and the DECIMAL rupee columns they are stored in. */
    protected const RUPEE_COLUMNS = [
        'max_discount_paise' => 'max_discount',
        'flat_off_paise' => 'flat_off',
        'min_order_paise' => 'min_order',
    ];

    protected function casts(): array
    {
        return [
            'type' => CouponType::class,
            'applies_to' => CouponAppliesTo::class,
            'percent_off' => 'integer',
            'max_discount' => 'decimal:2',
            'flat_off' => 'decimal:2',
            'min_order' => 'decimal:2',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'usage_limit' => 'integer',
            'per_customer_limit' => 'integer',
            'first_order_only' => 'boolean',
            'is_active' => 'boolean',
            'used_count' => 'integer',
            'blocked_at' => 'datetime',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(CouponRedemption::class);
    }

    /** Public URL of the offer image, or null when none or the path is not ours. */
    public function imageUrl(): ?string
    {
        return OfferImagePath::url($this->image_path, (int) $this->seller_id);
    }

    /** imageUrl() for a card: the small copy when there is one. */
    public function smallImageUrl(): ?string
    {
        return OfferImagePath::smallUrl($this->image_path, (int) $this->seller_id);
    }

    public function minOrder(): Money
    {
        return Money::fromPaise((int) $this->min_order_paise);
    }

    public function isBlocked(): bool
    {
        return $this->blocked_at !== null;
    }

    public function isExhausted(): bool
    {
        return $this->usage_limit !== null && (int) $this->used_count >= (int) $this->usage_limit;
    }

    /** "20% off up to ₹100" / "₹50 off" — what the offers list prints. */
    public function offerLabel(): string
    {
        if ($this->type === CouponType::Percent) {
            $cap = $this->max_discount_paise ? ' up to '.Money::fromPaise((int) $this->max_discount_paise)->format() : '';

            return "{$this->percent_off}% off{$cap}";
        }

        return Money::fromPaise((int) $this->flat_off_paise)->format().' off';
    }

    /** Value column for the list screens. */
    public function getOfferAttribute(): string
    {
        return $this->offerLabel();
    }

    public function getWindowAttribute(): string
    {
        return IstDate::dateTime($this->starts_at).' – '.IstDate::dateTime($this->ends_at);
    }
}
