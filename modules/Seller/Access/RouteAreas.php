<?php

declare(strict_types=1);

namespace Modules\Seller\Access;

use App\Enums\StaffPermission;
use Illuminate\Support\Str;

/**
 * Which area every seller.* route belongs to: the one place that says who may
 * open a screen. EnsureSellerArea enforces it on pages, downloads and Livewire
 * calls; the sidebar, dashboard and buttons hide what it would refuse.
 *
 * A route missing here is the owner's alone. A test asserts none is missing.
 */
final class RouteAreas
{
    /** No signed-in seller needed: the guest screens and Razorpay's webhook. */
    public const GUEST = 'guest';

    /** Every signed-in user of the account, staff included. */
    public const EVERYONE = 'everyone';

    /** Never open to staff, and never grantable. */
    public const OWNER = 'owner';

    /** Route name pattern => area. The first match counts, so a single route goes above its group. */
    private const AREAS = [
        'seller.login' => self::GUEST,
        'seller.register' => self::GUEST,
        'seller.password.forgot' => self::GUEST,
        'seller.razorpay.webhook' => self::GUEST,

        'seller.logout' => self::EVERYONE,
        'seller.dashboard' => self::EVERYONE,
        // Change password: the login's own, and nothing else on the page.
        'seller.account' => self::EVERYONE,
        'seller.no-access' => self::EVERYONE,
        // The store switcher. It lists only the shops the user may open.
        'seller.stores.index' => self::EVERYONE,

        'seller.order.*' => StaffPermission::Orders,
        'seller.booking.*' => StaffPermission::Bookings,
        'seller.enquiry.*' => StaffPermission::Bookings,
        'seller.table-booking.*' => StaffPermission::Tables,
        'seller.lodging.*' => StaffPermission::Lodging,
        'seller.item.stock' => StaffPermission::Stock,
        'seller.item.*' => StaffPermission::Products,
        'seller.service.*' => StaffPermission::Products,
        // What a petrol pump and a market yard trader list.
        'seller.pump.*' => StaffPermission::Products,
        'seller.trader.*' => StaffPermission::Products,
        'seller.store.*' => StaffPermission::Settings,
        'seller.shop-qr' => StaffPermission::Settings,
        'seller.shop-qr.*' => StaffPermission::Settings,
        'seller.review.*' => StaffPermission::Reviews,
        'seller.coupon.*' => StaffPermission::Coupons,
        'seller.payout.*' => StaffPermission::Earnings,

        'seller.stores.*' => self::OWNER,
        'seller.staff.*' => self::OWNER,
        'seller.status' => self::OWNER,
        'seller.kyc' => self::OWNER,
        'seller.kyc.*' => self::OWNER,
        'seller.support' => self::OWNER,
        'seller.subscription.*' => self::OWNER,
        'seller.wallet.*' => self::OWNER,
    ];

    /** The declared area, or null for a route nobody declared, which is the owner's alone. */
    public static function of(?string $route): StaffPermission|string|null
    {
        foreach (self::AREAS as $pattern => $area) {
            if ($route !== null && Str::is($pattern, $route)) {
                return $area;
            }
        }

        return null;
    }
}
