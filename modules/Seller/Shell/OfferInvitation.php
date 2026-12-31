<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Enums\BusinessType;
use App\Models\Seller;
use App\Repositories\Contracts\CouponRepositoryContract;
use App\Support\SellerItemKinds;
use App\Support\SellerPanelAccess;

/**
 * Whether the "Add your first offer" popup is due for a store (owner,
 * 30-12-2026): once after each switch to it and each sign-in, until the store
 * has an offer. An offer is a coupon in any state, the seller's own or one
 * ZooneOne made. A store whose screens are shut cannot add one, so it is not asked.
 * Nor is a lodge, which can have coupons but does not get this popup.
 */
final class OfferInvitation
{
    public function __construct(
        private readonly OfferTurn $turn,
        private readonly SellerPanelAccess $access,
        private readonly CouponRepositoryContract $coupons,
    ) {}

    /** The coupons are asked for last, so a store that was shown it costs no query. */
    public function isDue(Seller $store): bool
    {
        return $this->turn->isOpen((int) $store->id)
            && StoreCoupons::offered($store)
            && SellerItemKinds::type($store) !== BusinessType::Lodging
            && $this->access->allowsStore($store)
            && ! $this->coupons->existsForSeller((int) $store->id);
    }
}
