<?php

declare(strict_types=1);

namespace App\Actions\Coupon;

use App\Models\Seller;
use App\Support\IstDate;
use Illuminate\Database\Eloquent\Builder;

/**
 * Stamps today (IST) on the store as its "Add your first offer" popup opens.
 * False when another tab or device showed it first today: the where clause
 * decides, not a read before it.
 */
final class ClaimOfferPromptAction
{
    public function handle(Seller $store): bool
    {
        $today = IstDate::forInput(IstDate::today());

        return Seller::query()
            ->whereKey($store->id)
            ->where(fn (Builder $q) => $q->whereNull('offer_prompted_on')->orWhere('offer_prompted_on', '<', $today))
            ->update(['offer_prompted_on' => $today]) === 1;
    }
}
