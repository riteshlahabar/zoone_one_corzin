<?php

declare(strict_types=1);

namespace App\Lodging;

use App\Models\Seller;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\Money;

/**
 * What a stay owes ZooneOne and leaves the lodge, as for a table charge
 * (TableBookingCommission): the store's slab when booked, on what the customer
 * pays after a coupon, never more than that, the amounts kept. Earned once the
 * stay is over (RecordLodgingEarningAction).
 */
final class LodgingCommission
{
    public function __construct(private readonly SellerRepositoryContract $sellers) {}

    /** @return array{total_paise: int, commission_paise: int, seller_payout_paise: int} */
    public function forStay(Seller $store, Money $total): array
    {
        $slab = $this->sellers->commissionWithSource($store)['slab'];
        $commission = $slab === null ? 0 : min($slab->commissionOn($total)->toPaise(), $total->toPaise());

        return [
            'total_paise' => $total->toPaise(),
            'commission_paise' => $commission,
            'seller_payout_paise' => $total->toPaise() - $commission,
        ];
    }
}
