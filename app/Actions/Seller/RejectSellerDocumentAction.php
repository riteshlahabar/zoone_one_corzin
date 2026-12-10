<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Models\SellerDocument;
use App\Support\IstDate;

/**
 * An admin rejecting one KYC paper, with the reason the seller is shown.
 *
 * A rejected paper stays unverified, so it still blocks approval; the seller
 * replaces it from the KYC screen and the new upload starts clean.
 */
final class RejectSellerDocumentAction
{
    public function handle(SellerDocument $document, string $reason): SellerDocument
    {
        $document->forceFill([
            'verified_at' => null,
            'rejected_at' => IstDate::now(),
            'rejection_reason' => mb_substr(trim($reason), 0, 255),
        ])->save();

        return $document->refresh();
    }
}
