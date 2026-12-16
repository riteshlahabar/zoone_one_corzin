<?php

declare(strict_types=1);

namespace App\Actions\SubscriptionCoupon;

use App\Exceptions\DeleteBlockedException;
use App\Models\SubscriptionCoupon;
use App\Repositories\Contracts\SubscriptionCouponRepositoryContract;
use Illuminate\Support\Facades\DB;

/**
 * Delete a plan coupon nobody has used. One that has paid for a plan, or that
 * a seller is paying with right now, is deactivated instead.
 */
final class DeleteSubscriptionCouponAction
{
    public function __construct(private readonly SubscriptionCouponRepositoryContract $coupons) {}

    /** @throws DeleteBlockedException */
    public function handle(SubscriptionCoupon $coupon): void
    {
        DB::transaction(function () use ($coupon): void {
            // Locked first, so a seller cannot start paying with it meanwhile.
            $locked = $this->coupons->lock((int) $coupon->id);

            if ($locked === null) {
                return;
            }

            $held = $this->coupons->heldCount((int) $locked->id);
            $used = $this->coupons->usedCount((int) $locked->id);

            if ($held + $used > 0) {
                throw DeleteBlockedException::because('plan coupon', array_filter([
                    str('use')->plural($used)->toString() => $used,
                    str('unpaid request')->plural($held)->toString() => $held,
                ]));
            }

            $locked->delete();
        });
    }
}
