<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Enums\SellerEvent;
use App\Models\SellerDocument;
use App\Models\User;
use App\Support\IstDate;
use Illuminate\Support\Facades\DB;

/** Marks one KYC upload checked, or clears the mark, and records who did it. */
final class VerifySellerDocumentAction
{
    public function __construct(private readonly RecordSellerEventAction $history) {}

    public function handle(SellerDocument $document, bool $verified, User $by): SellerDocument
    {
        return DB::transaction(function () use ($document, $verified, $by): SellerDocument {
            $document->forceFill([
                'verified_at' => $verified ? IstDate::now() : null,
            ])->save();

            $this->history->handle(
                sellerId: (int) $document->seller_id,
                event: $verified ? SellerEvent::KycDocumentVerified : SellerEvent::KycDocumentUnverified,
                by: $by,
                meta: ['document' => $document->type->label(), 'file' => $document->original_name],
            );

            return $document->refresh();
        });
    }
}
