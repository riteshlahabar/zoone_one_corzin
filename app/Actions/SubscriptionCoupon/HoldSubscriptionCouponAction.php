<?php

declare(strict_types=1);

namespace App\Actions\SubscriptionCoupon;

use App\Enums\SubscriptionStatus;
use App\Exceptions\SubscriptionBlockedException;
use App\Exceptions\SubscriptionCouponRejectedException;
use App\Models\SellerSubscription;
use App\Repositories\Contracts\SubscriptionCouponRepositoryContract;
use App\SubscriptionCoupon\SubscriptionCouponEligibility;
use App\SubscriptionCoupon\SubscriptionCouponPricing;
use Illuminate\Support\Facades\DB;

/**
 * One coupon use is kept aside for a store while it pays online, so two
 * sellers can never both pay with the last one. The hold runs out by itself,
 * so an abandoned payment uses nothing up.
 *
 * Runs each time the payment window opens. While the hold lasts the agreed
 * price stands, whatever happened to the coupon. Once it has nearly run out
 * the coupon must pass every rule again, at the same price, to be held anew.
 */
final class HoldSubscriptionCouponAction
{
    public const MINUTES = 30;

    /** The payment window closes this much before the hold ends, so a slow bank is still in time. */
    public const MARGIN_MINUTES = 10;

    /** The least time a seller is given in the payment window. */
    private const SHORTEST_WINDOW_MINUTES = 5;

    public function __construct(
        private readonly SubscriptionCouponRepositoryContract $coupons,
        private readonly SubscriptionCouponEligibility $eligibility,
    ) {}

    /** @throws SubscriptionBlockedException */
    public function handle(SellerSubscription $subscription): void
    {
        if ($subscription->coupon_code === null) {
            return;
        }

        try {
            DB::transaction(fn () => $this->renew((int) $subscription->id));
        } catch (SubscriptionCouponRejectedException $e) {
            throw new SubscriptionBlockedException("Coupon {$subscription->coupon_code}: {$e->getMessage()} Cancel this request, then choose your plan again.");
        }
    }

    /** Seconds the payment window may stay open. */
    public static function secondsToPay(SellerSubscription $subscription): int
    {
        return max(0, (int) now()->diffInSeconds($subscription->coupon_held_until->subMinutes(self::MARGIN_MINUTES)));
    }

    /** @throws SubscriptionCouponRejectedException */
    private function renew(int $subscriptionId): void
    {
        $fresh = SellerSubscription::query()->whereKey($subscriptionId)->lockForUpdate()->firstOrFail();
        $enough = now()->addMinutes(self::MARGIN_MINUTES + self::SHORTEST_WINDOW_MINUTES);

        if ($fresh->status !== SubscriptionStatus::Pending || $fresh->coupon_held_until?->greaterThanOrEqualTo($enough)) {
            return;
        }

        $coupon = $fresh->subscription_coupon_id === null ? null : $this->coupons->lock((int) $fresh->subscription_coupon_id);

        if ($coupon === null) {
            throw SubscriptionCouponRejectedException::inactive();
        }

        $this->eligibility->assertUsable($coupon, $fresh->plan, $fresh->seller, $subscriptionId);

        if (! SubscriptionCouponPricing::quote($coupon, $fresh->planPrice())->total()->equals($fresh->price())) {
            throw SubscriptionCouponRejectedException::offerChanged();
        }

        $fresh->forceFill(['coupon_held_until' => now()->addMinutes(self::MINUTES)])->save();
    }
}
