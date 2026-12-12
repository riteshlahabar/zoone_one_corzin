<?php

declare(strict_types=1);

namespace App\Actions\Wallet;

use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\SellerLedgerEntry;

/**
 * Requirement 8.4: commission on a booking is earned only once it is
 * completed. Paid online, ZooneOne holds the money and the store's wallet is
 * credited with its share. Paid in cash to the provider, the store's wallet is
 * debited the commission (answer 6, as for COD orders).
 */
final class RecordBookingCompletionAction
{
    public function __construct(private readonly PostLedgerEntryAction $post) {}

    public function handle(Booking $booking): ?SellerLedgerEntry
    {
        $paidOnline = Payment::query()->where('booking_id', $booking->id)->captured()->get()
            ->contains(fn (Payment $p): bool => $p->isOnline());

        return $paidOnline
            ? $this->post->handle(
                sellerId: (int) $booking->seller_id,
                type: LedgerEntryType::OrderEarning,
                direction: LedgerDirection::Credit,
                amountPaise: (int) $booking->seller_payout_paise,
                bookingId: (int) $booking->id,
            )
            : $this->post->handle(
                sellerId: (int) $booking->seller_id,
                type: LedgerEntryType::CommissionDue,
                direction: LedgerDirection::Debit,
                amountPaise: (int) $booking->commission_paise,
                bookingId: (int) $booking->id,
            );
    }
}
