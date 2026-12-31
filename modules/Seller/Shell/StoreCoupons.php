<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Enums\CouponAppliesTo;
use App\Models\Seller;
use App\Support\SellerItemKinds;

/**
 * What a store's coupons are used on, from what its business type does: one
 * that takes bookings (a service or lodging store) on those, any other on its
 * basket. The coupon form and its import sample read this, so neither offers
 * what the store cannot sell.
 */
final class StoreCoupons
{
    /** A coupon comes off an order or a booking; a store that takes only enquiries has neither. */
    public static function offered(Seller $seller): bool
    {
        return ! SellerItemKinds::type($seller)->enquiryOnly();
    }

    public static function appliesTo(Seller $seller): CouponAppliesTo
    {
        return SellerItemKinds::type($seller)->takesBookings() ? CouponAppliesTo::Services : CouponAppliesTo::Products;
    }

    /** The hint under Minimum order: what the minimum is measured against. */
    public static function minimumHint(Seller $seller): string
    {
        return self::appliesTo($seller) === CouponAppliesTo::Services
            ? 'Booking price. Blank for none.'
            : 'Item subtotal. Blank for none.';
    }
}
