<?php

declare(strict_types=1);

namespace App\Actions\Wallet;

use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Models\Payout;
use App\Models\SellerLedgerEntry;

/**
 * A settlement the admin marked paid is money that left ZooneOne for the
 * store: one debit of its net_paise. Called by MarkPayoutPaidAction.
 *
 * Not on build: a built settlement is only a promise. While pending it is
 * subtracted from what the store may withdraw (SellerWallet), never twice.
 */
final class RecordPayoutPaidAction
{
    public function __construct(private readonly PostLedgerEntryAction $post) {}

    public function handle(Payout $payout): ?SellerLedgerEntry
    {
        return $this->post->handle(
            sellerId: (int) $payout->seller_id,
            type: LedgerEntryType::Payout,
            direction: LedgerDirection::Debit,
            amountPaise: (int) $payout->net_paise,
            payoutId: (int) $payout->id,
            note: $payout->reference !== null ? 'Bank ref '.$payout->reference : null,
            createdBy: $payout->paid_by !== null ? (int) $payout->paid_by : null,
        );
    }
}
