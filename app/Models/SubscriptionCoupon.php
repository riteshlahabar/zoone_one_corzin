<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CouponType;
use App\Models\Concerns\StoresRupees;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A plan coupon: ZooneOne's discount for a seller on one subscription payment.
 * Not a store coupon (App\Models\Coupon), which a seller gives to customers.
 */
#[Fillable([
    'code', 'title', 'type', 'percent_off', 'max_discount_paise', 'flat_off_paise',
    'applies_to_all_plans', 'starts_on', 'ends_on', 'usage_limit', 'per_seller_limit', 'is_active',
])]
class SubscriptionCoupon extends Model
{
    use StoresRupees;

    /** Paise attributes and the DECIMAL rupee columns they are stored in. */
    protected const RUPEE_COLUMNS = [
        'max_discount_paise' => 'max_discount',
        'flat_off_paise' => 'flat_off',
    ];

    protected function casts(): array
    {
        return [
            'type' => CouponType::class,
            'percent_off' => 'integer',
            'max_discount' => 'decimal:2',
            'flat_off' => 'decimal:2',
            'applies_to_all_plans' => 'boolean',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'usage_limit' => 'integer',
            'per_seller_limit' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** The chosen plans; meaningful only when applies_to_all_plans is false. */
    public function plans(): BelongsToMany
    {
        return $this->belongsToMany(SubscriptionPlan::class, 'subscription_coupon_plans');
    }

    /** One row per plan really paid with this coupon. */
    public function redemptions(): HasMany
    {
        return $this->hasMany(SubscriptionCouponRedemption::class);
    }

    /** "20% off up to ₹500.00" / "₹200.00 off". */
    protected function offer(): Attribute
    {
        return Attribute::get(function (): string {
            if ($this->type === CouponType::Flat) {
                return Money::fromPaise((int) $this->flat_off_paise)->format().' off';
            }

            $cap = $this->max_discount_paise === null ? '' : ' up to '.Money::fromPaise((int) $this->max_discount_paise)->format();

            return "{$this->percent_off}% off{$cap}";
        });
    }

    protected function plansLabel(): Attribute
    {
        return Attribute::get(fn (): string => $this->applies_to_all_plans
            ? 'All plans'
            : ($this->plans->pluck('name')->implode('; ') ?: 'No plan'));
    }
}
