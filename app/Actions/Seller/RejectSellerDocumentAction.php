<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Enums\SellerEvent;
use App\Models\SellerDocument;
use App\Models\User;
use App\Support\IstDate;
use Illuminate\Support\Facades\DB;

/**
 * An admin rejecting one KYC paper, with the reason the seller is shown.
 *
 * A rejected paper stays unverified, so it still blocks approval; the seller
 * replaces it from the KYC screen and the new upload starts clean.
 */
final class RejectSellerDocumentAction
{
    public function __construct(private readonly RecordSellerEventAction $history) {}

    public function handle(SellerDocument $document, string $reason, User $by): SellerDocument
    {
        $reason = mb_substr(trim($reason), 0, 255);

        return DB::transaction(function () use ($document, $reason, $by): SellerDocument {
            $document->forceFill([
                'verified_at' => null,
                'rejected_at' => IstDate::now(),
                'rejection_reason' => $reason,
            ])->save();

            // KYC is the account's: the event names the account, not a store.
            $this->history->forAccount(
                accountId: (int) $document->seller_account_id,
                event: SellerEvent::KycDocumentRejected,
                by: $by,
                reason: $reason,
                meta: ['document' => $document->type->label(), 'file' => $document->original_name],
            );

            return $document->refresh();
        });
    }
}
