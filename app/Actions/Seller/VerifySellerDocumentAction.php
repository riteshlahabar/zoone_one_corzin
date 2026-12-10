<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Models\SellerDocument;
use App\Support\IstDate;

/** Marks one KYC upload checked, or clears the mark. Verifying clears any rejection. */
final class VerifySellerDocumentAction
{
    public function handle(SellerDocument $document, bool $verified = true): SellerDocument
    {
        $document->forceFill($verified
            ? ['verified_at' => IstDate::now(), 'rejected_at' => null, 'rejection_reason' => null]
            : ['verified_at' => null]
        )->save();

        return $document->refresh();
    }
}
