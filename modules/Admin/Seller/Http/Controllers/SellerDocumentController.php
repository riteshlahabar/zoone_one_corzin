<?php

declare(strict_types=1);

namespace Modules\Admin\Seller\Http\Controllers;

use App\Models\Seller;
use App\Models\SellerDocument;
use App\Support\PrivateFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves a KYC file inline, so the review screen can show it in a popup.
 * The document is looked up scoped to the seller in the URL, so a document id
 * belonging to another seller cannot be fetched (no IDOR), and files live on
 * the private disk rather than under public/. The route sits behind EnsureAdmin.
 *
 * Which types show inline, and the headers, are PrivateFile's rule.
 */
final class SellerDocumentController
{
    public function __invoke(int $seller, int $document): StreamedResponse
    {
        return $this->stream(SellerDocument::query()
            ->where('seller_account_id', Seller::query()->whereKey($seller)->select('seller_account_id'))
            ->findOrFail($document));
    }

    /** The same file reached from the seller account's own review screen (it may have no store yet). */
    public function forAccount(int $account, int $document): StreamedResponse
    {
        return $this->stream(SellerDocument::query()->where('seller_account_id', $account)->findOrFail($document));
    }

    private function stream(SellerDocument $record): StreamedResponse
    {
        return PrivateFile::response($record->path, $record->original_name);
    }
}
