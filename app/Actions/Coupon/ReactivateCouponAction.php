<?php

declare(strict_types=1);

namespace App\Actions\Coupon;

use App\Actions\Seller\RecordSellerEventAction;
use App\Enums\SellerEvent;
use App\Enums\UserRole;
use App\Models\Coupon;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * An admin lifting their own block on a seller's coupon. Only a blocked
 * coupon: one the seller switched off is the seller's to switch on. Dates and
 * usage limits still apply.
 */
final class ReactivateCouponAction
{
    /** @throws AuthorizationException */
    public function handle(Coupon $coupon, User $admin): Coupon
    {
        if ($admin->role !== UserRole::Admin) {
            throw new AuthorizationException('Only an admin can reactivate a seller coupon.');
        }

        if (! $coupon->isBlocked()) {
            return $coupon;
        }

        return DB::transaction(function () use ($coupon, $admin): Coupon {
            $coupon->forceFill(['is_active' => true, 'blocked_at' => null, 'blocked_by' => null])->save();

            app(RecordSellerEventAction::class)->handle((int) $coupon->seller_id, SellerEvent::CouponReactivated, $admin, meta: [
                'coupon' => $coupon->code,
            ]);

            return $coupon;
        });
    }
}
