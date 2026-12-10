<?php

declare(strict_types=1);

namespace App\Actions\Coupon;

use App\Enums\UserRole;
use App\Models\Coupon;
use App\Models\User;
use App\Support\IstDate;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * An admin switching off a seller's coupon for abuse. The block is stamped so
 * the seller cannot switch it back on; baskets holding it are refused at
 * checkout by the eligibility check. Orders already placed keep their
 * discount.
 */
final class DeactivateCouponAction
{
    /** @throws AuthorizationException */
    public function handle(Coupon $coupon, User $admin): Coupon
    {
        if ($admin->role !== UserRole::Admin) {
            throw new AuthorizationException('Only an admin can deactivate a seller coupon.');
        }

        $coupon->forceFill([
            'is_active' => false,
            'blocked_at' => IstDate::now(),
            'blocked_by' => $admin->id,
        ])->save();

        return $coupon;
    }
}
