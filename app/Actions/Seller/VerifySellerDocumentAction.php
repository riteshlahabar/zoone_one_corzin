<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Enums\SellerEvent;
use App\Models\SellerDocument;
use App\Models\User;
use App\Support\IstDate;
use Illuminate\Support\Facades\DB;

/**
 * Marks one KYC upload checked, or clears the mark, and records who did it.
 * Verifying clears any rejection.
 */
final class VerifySellerDocumentAction
{
    public function __construct(private readonly RecordSellerEventAction $history) {}

    public function handle(SellerDocument $document, bool $verified, User $by): SellerDocument
    {
        return DB::transaction(function () use ($document, $verified, $by): SellerDocument {
            $document->forceFill($verified
                ? ['verified_at' => IstDate::now(), 'rejected_at' => null, 'rejection_reason' => null]
                : ['verified_at' => null]
            )->save();

            // KYC is the account's: the event names the account, not a store.
            $this->history->forAccount(
                accountId: (int) $document->seller_account_id,
                event: $verified ? SellerEvent::KycDocumentVerified : SellerEvent::KycDocumentUnverified,
                by: $by,
                meta: ['document' => $document->type->label(), 'file' => $document->original_name],
            );

            return $document->refresh();
        });
    }
}
