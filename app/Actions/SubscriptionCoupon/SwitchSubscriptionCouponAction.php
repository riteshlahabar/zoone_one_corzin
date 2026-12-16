<?php

declare(strict_types=1);

namespace App\Actions\SubscriptionCoupon;

use App\Models\SubscriptionCoupon;

/** Activate or deactivate a plan coupon. A payment already started keeps its price. */
final class SwitchSubscriptionCouponAction
{
    public function handle(SubscriptionCoupon $coupon, bool $active): SubscriptionCoupon
    {
        $coupon->update(['is_active' => $active]);

        return $coupon;
    }
}
