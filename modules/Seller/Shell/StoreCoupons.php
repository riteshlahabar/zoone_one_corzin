<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Enums\CouponAppliesTo;
use App\Enums\ItemKind;
use App\Models\Seller;
use App\Support\SellerItemKinds;

/**
 * What a store's coupons are used on, from its business type: a service
 * store's on bookings, any other store's on its basket. The coupon form and
 * its import sample read this, so neither offers what the store cannot sell.
 */
final class StoreCoupons
{
    /** A coupon is used on a basket or a service booking; a store without items has neither. */
    public static function offered(Seller $seller): bool
    {
        return SellerItemKinds::for($seller) !== [];
    }

    public static function appliesTo(Seller $seller): CouponAppliesTo
    {
        return SellerItemKinds::allows($seller, ItemKind::Service) ? CouponAppliesTo::Services : CouponAppliesTo::Products;
    }

    /** The hint under Minimum order: what the minimum is measured against. */
    public static function minimumHint(Seller $seller): string
    {
        return self::appliesTo($seller) === CouponAppliesTo::Services
            ? 'Booking price. Blank for none.'
            : 'Item subtotal. Blank for none.';
    }
}
