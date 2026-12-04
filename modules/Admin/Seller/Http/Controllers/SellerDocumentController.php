<?php

declare(strict_types=1);

namespace Modules\Admin\Seller\Http\Controllers;

use App\Models\SellerDocument;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves a KYC file. The document is looked up scoped to the seller in the URL,
 * so a document id belonging to another seller cannot be fetched (no IDOR), and
 * files live on the private disk rather than under public/.
 */
final class SellerDocumentController
{
    public function __invoke(int $seller, int $document): StreamedResponse
    {
        $record = SellerDocument::query()
            ->where('seller_id', $seller)
            ->findOrFail($document);

        abort_unless(Storage::disk('local')->exists($record->path), 404);

        return Storage::disk('local')->response($record->path, $record->original_name);
    }
}
