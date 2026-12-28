<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SubscriptionState;
use App\Enums\SubscriptionStatus;
use App\Models\Concerns\StoresRupees;
use App\Support\Money;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * One store's request for, or period on, a plan. Plan name, price and length
 * are snapshots, and so are a plan coupon's code and discount: `price` is what
 * the store pays, planPrice() what the plan cost before the coupon.
 * status, the window and the decision stamps are not fillable:
 * only the Actions in app/Actions/Subscription move them.
 */
#[Fillable([
    'seller_id', 'subscription_plan_id', 'plan_name',
    'price_paise', 'duration_days', 'duration_months', 'payment_reference',
    'subscription_coupon_id', 'coupon_code', 'coupon_discount_paise', 'coupon_held_until',
])]
class SellerSubscription extends Model
{
    use StoresRupees;

    /** Paise attributes and the DECIMAL rupee columns they are stored in. */
    protected const RUPEE_COLUMNS = [
        'price_paise' => 'price',
        'coupon_discount_paise' => 'coupon_discount',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'status' => SubscriptionStatus::class,
            'price' => 'decimal:2',
            'coupon_discount' => 'decimal:2',
            'coupon_held_until' => 'datetime',
            'duration_days' => 'integer',
            'duration_months' => 'integer',
            'auto_renew' => 'boolean',
            'auto_renew_consented_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'publish_prompted_at' => 'datetime',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function price(): Money
    {
        return Money::fromPaise((int) $this->price_paise);
    }

    /** The counted use of a plan coupon; only a plan really paid with one has it. */
    public function couponRedemption(): HasOne
    {
        return $this->hasOne(SubscriptionCouponRedemption::class);
    }

    public function couponDiscount(): Money
    {
        return Money::fromPaise((int) $this->coupon_discount_paise);
    }

    /** The plan's own price, before any coupon. */
    public function planPrice(): Money
    {
        return $this->price()->add($this->couponDiscount());
    }

    /** planPrice() as a value, for the list screens. */
    protected function planPricePaise(): Attribute
    {
        return Attribute::get(fn (): int => $this->planPrice()->toPaise());
    }

    /** Status plus today's date — what every screen shows. */
    protected function state(): Attribute
    {
        return Attribute::get(function (): SubscriptionState {
            $now = now();

            return match (true) {
                $this->status === SubscriptionStatus::Pending => SubscriptionState::Pending,
                $this->status === SubscriptionStatus::Rejected => SubscriptionState::Rejected,
                $this->status === SubscriptionStatus::Cancelled => SubscriptionState::Cancelled,
                $this->starts_at !== null && $this->starts_at->greaterThan($now) => SubscriptionState::Scheduled,
                $this->ends_at !== null && $this->ends_at->lessThanOrEqualTo($now) => SubscriptionState::Expired,
                default => SubscriptionState::Running,
            };
        });
    }

    /** Whole days left on a running period, rounded up; 0 when it is not running. */
    public function daysLeft(): int
    {
        if ($this->state !== SubscriptionState::Running || $this->ends_at === null) {
            return 0;
        }

        return (int) ceil(now()->diffInSeconds($this->ends_at) / 86400);
    }

    /** Active and covering this instant, or ended less than $graceDays ago (requirement 6.14). */
    #[Scope]
    protected function coversAt(Builder $query, DateTimeInterface $at, int $graceDays): void
    {
        $query->where('status', SubscriptionStatus::Active->value)
            ->where('starts_at', '<=', $at)
            ->where('ends_at', '>', CarbonImmutable::instance($at)->subDays($graceDays));
    }

    /** Was active, and its last day has passed. */
    #[Scope]
    protected function endedBy(Builder $query, DateTimeInterface $at): void
    {
        $query->where('status', SubscriptionStatus::Active->value)->where('ends_at', '<=', $at);
    }

    /** Active, and ending in the next $days days. */
    #[Scope]
    protected function endingWithinDays(Builder $query, DateTimeInterface $at, int $days): void
    {
        $query->where('status', SubscriptionStatus::Active->value)
            ->whereBetween('ends_at', [$at, CarbonImmutable::instance($at)->addDays($days)]);
    }

    /** Active and covering this instant. */
    #[Scope]
    protected function runningAt(Builder $query, DateTimeInterface $at): void
    {
        $query->where('status', SubscriptionStatus::Active->value)
            ->where('starts_at', '<=', $at)
            ->where('ends_at', '>', $at);
    }
}
