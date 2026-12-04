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
 * effective_from — the shared slab is never edited, and any earlier override is
 * closed off the day before, so history stays readable.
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
