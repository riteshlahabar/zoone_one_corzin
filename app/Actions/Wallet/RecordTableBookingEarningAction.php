<?php

declare(strict_types=1);

namespace App\Actions\Wallet;

use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Models\Payment;
use App\Models\SellerLedgerEntry;
use App\Models\TableBooking;

/**
 * Requirement 8.4, as for service bookings: a paid table booking's commission
 * is earned once the visit is completed, or the party did not come. ZooneOne
 * holds the online money, so the restaurant's wallet is credited with its
 * share. A free booking has nothing to post.
 */
final class RecordTableBookingEarningAction
{
    public function __construct(private readonly PostLedgerEntryAction $post) {}

    public function handle(TableBooking $booking): ?SellerLedgerEntry
    {
        $paidOnline = Payment::query()->where('table_booking_id', $booking->id)->captured()->get()
            ->contains(fn (Payment $p): bool => $p->isOnline());

        return $paidOnline
            ? $this->post->handle(
                sellerId: (int) $booking->seller_id,
                type: LedgerEntryType::OrderEarning,
                direction: LedgerDirection::Credit,
                amountPaise: (int) $booking->seller_payout_paise,
                note: 'Table booking '.$booking->reference,
                tableBookingId: (int) $booking->id,
            )
            : null;
    }
}
