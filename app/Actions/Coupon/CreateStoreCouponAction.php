<?php

declare(strict_types=1);

namespace App\Actions\Coupon;

use App\Actions\Coupon\Data\CouponData;
use App\Enums\UserRole;
use App\Models\Coupon;
use App\Models\Seller;
use App\Models\User;
use App\Support\SellerPanelAccess;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * An admin creating a coupon for a store they picked. The coupon is the
 * store's own, saved exactly as its seller would save it and funded by the
 * store. Only a store whose seller could open the coupon screen qualifies.
 */
final class CreateStoreCouponAction
{
    public function __construct(
        private readonly SaveCouponAction $save,
        private readonly SellerPanelAccess $access,
    ) {}

    /** @throws AuthorizationException */
    public function handle(Seller $store, CouponData $data, User $admin): Coupon
    {
        if ($admin->role !== UserRole::Admin) {
            throw new AuthorizationException('Only an admin can create a coupon for a store.');
        }

        abort_unless($this->access->allowsStore($store), 404);

        return $this->save->handle((int) $store->id, $data);
    }
}
