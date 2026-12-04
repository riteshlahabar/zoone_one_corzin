<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Models\SellerDocument;
use App\Support\IstDate;

/** Marks one KYC upload checked, or clears the mark. */
final class VerifySellerDocumentAction
{
    public function handle(SellerDocument $document, bool $verified = true): SellerDocument
    {
        $document->forceFill([
            'verified_at' => $verified ? IstDate::now() : null,
        ])->save();

        return $document->refresh();
    }
}
