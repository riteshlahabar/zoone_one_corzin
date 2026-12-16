<?php

declare(strict_types=1);

namespace App\Actions\SubscriptionCoupon;

use App\Actions\SubscriptionCoupon\Data\SubscriptionCouponData;
use App\Models\SubscriptionCoupon;
use Illuminate\Support\Facades\DB;

/**
 * Create a plan coupon, or edit one in place. Editing is safe: a plan request
 * keeps the code and discount it was priced with.
 */
final class SaveSubscriptionCouponAction
{
    public function handle(SubscriptionCouponData $data, ?SubscriptionCoupon $existing = null): SubscriptionCoupon
    {
        return DB::transaction(function () use ($data, $existing): SubscriptionCoupon {
            $coupon = $existing ?? new SubscriptionCoupon;
            $coupon->fill($data->toAttributes())->save();
            $coupon->plans()->sync($data->planIds);

            return $coupon;
        });
    }
}
