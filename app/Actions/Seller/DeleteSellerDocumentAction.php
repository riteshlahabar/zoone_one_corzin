<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Exceptions\DocumentLockedException;
use App\Models\SellerDocument;
use Illuminate\Support\Facades\Storage;

/**
 * A seller withdrawing a KYC paper it uploaded by mistake.
 *
 * Only while it is unverified: once an admin has checked it, it is the record
 * the approval rests on and only support may change it.
 *
 * The file is removed with the row. Shared hosting has no sweeper process, so
 * anything left behind stays behind.
 */
final class DeleteSellerDocumentAction
{
    public function handle(SellerDocument $document): void
    {
        if ($document->isVerified()) {
            throw DocumentLockedException::verified($document->type);
        }

        Storage::disk('local')->delete($document->path);

        $document->delete();
    }
}
