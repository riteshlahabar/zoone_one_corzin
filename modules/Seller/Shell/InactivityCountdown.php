<?php

declare(strict_types=1);

namespace Modules\Seller\Shell;

use App\Enums\SellerStatus;
use App\Models\Seller;
use App\Support\IstDate;

/**
 * The dashboard's "use it or lose it" notice: how long an approved store has
 * before the nightly sweep (sellers:deactivate-inactive) deactivates it for
 * inactivity. Same window the sweep reads — config('seller.inactivity.days').
 */
final class InactivityCountdown
{
    /** @return array{days: int, daysLeft: int, lastActive: ?string}|null Null unless the store is approved — only those are swept. */
    public function for(?Seller $seller): ?array
    {
        if ($seller === null || $seller->status !== SellerStatus::Approved) {
            return null;
        }

        $days = (int) config('seller.inactivity.days', 30);
        $lastActive = $seller->last_active_at;

        $daysLeft = $lastActive === null
            ? $days
            : max(0, (int) ceil(IstDate::now()->diffInMinutes($lastActive->copy()->addDays($days), false) / 1440));

        return [
            'days' => $days,
            'daysLeft' => min($days, $daysLeft),
            'lastActive' => $lastActive === null ? null : IstDate::dateTime($lastActive),
        ];
    }
}
