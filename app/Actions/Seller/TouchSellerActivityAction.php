<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Models\Seller;
use App\Support\IstDate;

/**
 * Records that the owner used their panel. This is the only writer of
 * last_active_at during normal trading, so "activity" means one thing:
 * the signed-in seller opened a screen of their own panel.
 *
 * Throttled by config('seller.inactivity.stamp_after_minutes') — a seller
 * working a busy evening costs a few writes, not one per request.
 */
final class TouchSellerActivityAction
{
    public function handle(Seller $seller): void
    {
        if (! $this->isStale($seller)) {
            return;
        }

        // forceFill, not update(): last_active_at is deliberately absent from
        // $fillable so no form or API payload can ever set it.
        $seller->forceFill(['last_active_at' => IstDate::now()])->save();
    }

    private function isStale(Seller $seller): bool
    {
        $stamp = $seller->last_active_at;

        if ($stamp === null) {
            return true;
        }

        $minutes = (int) config('seller.inactivity.stamp_after_minutes', 15);

        return $stamp->lte(IstDate::now()->subMinutes($minutes));
    }
}
