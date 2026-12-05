<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Models\CommissionSlab;
use App\Models\Seller;
use App\Support\Money;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;

/**
 * A per-seller commission override. Always a new row with its own
 * effective_from — the shared slab is never edited, so history stays readable.
 *
 * The outgoing override's effective_to is set to the new effective_from, not to
 * the day before, which leaves both rows effective on that one boundary day.
 * CommissionSlab::effectiveOn() is inclusive at both ends and cannot break the
 * tie; SellerRepository::effectiveCommissionSlab() does, by ordering on
 * effective_from descending and taking the newest. Anything else resolving a
 * seller's rate must break the tie the same way, or close the row a day earlier
 * here and update that repository method with it.
 */
final class SetSellerCommissionAction
{
    public function handle(
        Seller $seller,
        int $rateBps,
        Money $flatFee,
        DateTimeInterface $effectiveFrom,
    ): CommissionSlab {
        return DB::transaction(function () use ($seller, $rateBps, $flatFee, $effectiveFrom): CommissionSlab {
            CommissionSlab::query()
                ->where('seller_id', $seller->id)
                ->whereNull('effective_to')
                ->update(['effective_to' => $effectiveFrom]);

            return CommissionSlab::query()->create([
                'name' => "Override — {$seller->store_name}",
                'super_category_id' => $seller->super_category_id,
                'seller_id' => $seller->id,
                'rate_bps' => $rateBps,
                'flat_fee_paise' => $flatFee->toPaise(),
                'effective_from' => $effectiveFrom,
                'is_active' => true,
            ]);
        });
    }
}
