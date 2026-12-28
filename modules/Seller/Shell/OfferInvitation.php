<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Models\Seller;
use App\Repositories\Contracts\CouponRepositoryContract;
use App\Support\IstDate;

/**
 * Whether the "Add your first offer" popup is due for a store (owner,
 * 28-12-2026): once a day, on the IST calendar, until the store has an offer.
 * An offer is a coupon in any state, the seller's own or one ZooneOne made.
 */
final class OfferInvitation
{
    private const SHOWN_ON = 'offer_prompted_on';

    public function __construct(private readonly CouponRepositoryContract $coupons) {}

    /** The coupons are asked for last, so a store shown it today costs no query. */
    public function isDue(Seller $store): bool
    {
        return StoreCoupons::offered($store)
            && $this->notShownToday($store)
            && ! $this->coupons->existsForSeller((int) $store->id);
    }

    /** New code, migration still to run: without its column the popup is never due, and the dashboard opens as before. */
    private function notShownToday(Seller $store): bool
    {
        $columns = $store->getAttributes();

        return array_key_exists(self::SHOWN_ON, $columns)
            && (string) $columns[self::SHOWN_ON] < IstDate::forInput(IstDate::today());
    }
}
