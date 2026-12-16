<?php

declare(strict_types=1);

namespace App\Actions\SubscriptionCoupon;

use App\Models\SellerSubscription;
use App\Models\SubscriptionCouponRedemption;

/**
 * Counts one use of a plan coupon, for a plan that has just been paid. Runs
 * inside ActivateSubscriptionAction's transaction, the one door from "waiting
 * for payment" to "active", so a failed or abandoned payment never gets here
 * and a repeated callback finds the use already counted.
 */
final class RecordSubscriptionCouponUseAction
{
    public function handle(SellerSubscription $paid): void
    {
        if ($paid->subscription_coupon_id === null) {
            return;
        }

        SubscriptionCouponRedemption::query()->firstOrCreate(
            ['seller_subscription_id' => $paid->id],
            ['subscription_coupon_id' => $paid->subscription_coupon_id],
        );
    }
}
