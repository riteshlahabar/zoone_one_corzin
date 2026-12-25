<?php

declare(strict_types=1);

namespace App\Actions\Wallet;

use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Models\LodgingBooking;
use App\Models\Payment;
use App\Models\SellerLedgerEntry;

/**
 * As for table bookings: ZooneOne holds the online money, so the lodge's
 * wallet is credited with its share of a stay that is over, once.
 */
final class RecordLodgingEarningAction
{
    public function __construct(private readonly PostLedgerEntryAction $post) {}

    public function handle(LodgingBooking $booking): ?SellerLedgerEntry
    {
        $paidOnline = Payment::query()->where('lodging_booking_id', $booking->id)->captured()->get()
            ->contains(fn (Payment $p): bool => $p->isOnline());

        return $paidOnline
            ? $this->post->handle(
                sellerId: (int) $booking->seller_id,
                type: LedgerEntryType::OrderEarning,
                direction: LedgerDirection::Credit,
                amountPaise: (int) $booking->seller_payout_paise,
                note: 'Lodging booking '.$booking->reference,
                lodgingBookingId: (int) $booking->id,
            )
            : null;
    }
}
