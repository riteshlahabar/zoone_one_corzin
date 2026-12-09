<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use App\Enums\SellerDocumentType;
use App\Models\Seller;

/**
 * KYC is compulsory before approval, so every fixture that approves a store
 * gives it the required papers, already verified. Rows only — no files —
 * because approval reads the rows.
 */
trait VerifiesKyc
{
    private function giveVerifiedKyc(Seller $seller): void
    {
        foreach (SellerDocumentType::required() as $type) {
            $seller->documents()->create([
                'type' => $type->value,
                'original_name' => $type->value.'.pdf',
                'path' => 'kyc/fixture-'.$type->value.'.pdf',
                'mime' => 'application/pdf',
                'size_bytes' => 1024,
            ])->forceFill(['verified_at' => now()])->save();
        }
    }
}
