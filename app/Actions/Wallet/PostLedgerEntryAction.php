<?php

declare(strict_types=1);

namespace App\Actions\Wallet;

use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Enums\LedgerHoldStatus;
use App\Models\SellerLedgerEntry;
use Carbon\CarbonInterface;

/**
 * The only writer of seller_ledger_entries.
 *
 * Idempotent per source: an order posts each type once, a refund request, a
 * payout and a withdrawal once each — checked here and enforced by the
 * table's unique keys. A zero amount writes nothing (a 0% commission owes
 * nothing). A refund request's entry names the request and not the order, or
 * an order's second refund would break its one-entry-per-type key.
 */
final class PostLedgerEntryAction
{
    public function handle(
        int $sellerId,
        LedgerEntryType $type,
        LedgerDirection $direction,
        int $amountPaise,
        ?int $orderId = null,
        ?int $payoutId = null,
        ?int $withdrawalId = null,
        ?string $note = null,
        ?int $createdBy = null,
        ?CarbonInterface $releaseAt = null,
        ?int $holdDays = null,
        ?int $bookingId = null,
        ?int $refundRequestId = null,
        ?int $tableBookingId = null,
        ?int $lodgingBookingId = null,
    ): ?SellerLedgerEntry {
        if ($amountPaise <= 0) {
            return null;
        }

        $existing = match (true) {
            $bookingId !== null => SellerLedgerEntry::query()->where('booking_id', $bookingId)->where('type', $type->value)->first(),
            $tableBookingId !== null => SellerLedgerEntry::query()->where('table_booking_id', $tableBookingId)->where('type', $type->value)->first(),
            $lodgingBookingId !== null => SellerLedgerEntry::query()->where('lodging_booking_id', $lodgingBookingId)->where('type', $type->value)->first(),
            $refundRequestId !== null => SellerLedgerEntry::query()->where('refund_request_id', $refundRequestId)->first(),
            default => $this->existing($type, $orderId, $payoutId, $withdrawalId),
        };

        if ($existing !== null) {
            return $existing;
        }

        return SellerLedgerEntry::query()->create([
            'seller_id' => $sellerId,
            'type' => $type->value,
            'direction' => $direction->value,
            'amount_paise' => $amountPaise,
            'order_id' => $orderId,
            'refund_request_id' => $refundRequestId,
            'booking_id' => $bookingId,
            'table_booking_id' => $tableBookingId,
            'lodging_booking_id' => $lodgingBookingId,
            'payout_id' => $payoutId,
            'withdrawal_request_id' => $withdrawalId,
            'note' => $note,
            'created_by' => $createdBy,
            // A release date makes the row a held credit (see LedgerHoldStatus).
            'hold_status' => $releaseAt === null ? null : LedgerHoldStatus::OnHold->value,
            'release_at' => $releaseAt,
            'hold_days' => $releaseAt === null ? null : $holdDays,
        ]);
    }

    private function existing(LedgerEntryType $type, ?int $orderId, ?int $payoutId, ?int $withdrawalId): ?SellerLedgerEntry
    {
        return match (true) {
            $orderId !== null => SellerLedgerEntry::query()
                ->where('order_id', $orderId)->where('type', $type->value)->first(),
            $payoutId !== null => SellerLedgerEntry::query()->where('payout_id', $payoutId)->first(),
            $withdrawalId !== null => SellerLedgerEntry::query()->where('withdrawal_request_id', $withdrawalId)->first(),
            default => null,
        };
    }
}
