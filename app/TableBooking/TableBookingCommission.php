<?php

declare(strict_types=1);

namespace App\TableBooking;

use App\Models\CommissionSlab;
use App\Models\Seller;
use App\Repositories\Contracts\SellerRepositoryContract;
use App\Support\GstRateResolver;
use App\Support\GstSplit;
use App\Support\Money;

/**
 * What a paid table booking owes ZooneOne and leaves the restaurant, as for
 * orders (OrderLineData): the store's slab when booked, the amounts kept;
 * each dish a line, its commission on the price without GST (prices are
 * GST-inclusive) and never more than the line; the table charge one line.
 * Earned once the visit is completed (RecordTableBookingEarningAction).
 */
final class TableBookingCommission
{
    public function __construct(
        private readonly SellerRepositoryContract $sellers,
        private readonly GstRateResolver $gstRates,
    ) {}

    /**
     * @param  list<TableDish>  $dishes
     * @return array{total_paise: int, commission_paise: int, seller_payout_paise: int}
     */
    public function forBooking(Seller $store, int $chargePaise, array $dishes): array
    {
        $total = $chargePaise + array_sum(array_map(fn (TableDish $dish): int => $dish->lineTotalPaise(), $dishes));

        if ($total === 0) {
            return ['total_paise' => 0, 'commission_paise' => 0, 'seller_payout_paise' => 0];
        }

        $slab = $this->sellers->commissionWithSource($store)['slab'];
        $commission = $chargePaise > 0 ? $this->on($slab, $chargePaise, 0) : 0;

        foreach ($dishes as $dish) {
            $commission += $this->on($slab, $dish->lineTotalPaise(), $this->gstRates->bpsFor($dish->item, $store));
        }

        return [
            'total_paise' => $total,
            'commission_paise' => $commission,
            'seller_payout_paise' => $total - $commission,
        ];
    }

    private function on(?CommissionSlab $slab, int $linePaise, int $gstBps): int
    {
        if ($slab === null) {
            return 0;
        }

        $base = Money::fromPaise(GstSplit::ofInclusive($linePaise, $gstBps)->taxablePaise);

        return min($slab->commissionOn($base)->toPaise(), $linePaise);
    }
}
