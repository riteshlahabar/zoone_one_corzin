<?php

declare(strict_types=1);

namespace Modules\Admin\Seller\Http\Controllers;

use App\Models\Seller;
use App\Models\SellerDocument;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves a KYC file inline, so the review screen can show it in a modal.
 * The document is looked up scoped to the seller in the URL, so a document id
 * belonging to another seller cannot be fetched (no IDOR), and files live on
 * the private disk rather than under public/. The route sits behind EnsureAdmin.
 *
 * Only the types the upload accepts (PDF, JPEG, PNG) are rendered; anything
 * else is forced to a download. The response may be framed by this origin
 * only, and its own CSP stops it running script.
 */
final class SellerDocumentController
{
    private const INLINE_TYPES = ['application/pdf', 'image/jpeg', 'image/png'];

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
        $disk = Storage::disk('local');

        abort_unless($disk->exists($record->path), 404);

        $mime = (string) $disk->mimeType($record->path);
        $inline = in_array($mime, self::INLINE_TYPES, true);

        return $disk->response($record->path, $record->original_name, [
            'Content-Type' => $inline ? $mime : 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Content-Security-Policy' => $this->policy($mime),
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
        ], $inline ? 'inline' : 'attachment');
    }

    /**
     * No script anywhere. Images also get `sandbox`; PDFs cannot, because
     * browsers refuse to run their PDF viewer in a sandboxed document.
     */
    private function policy(string $mime): string
    {
        $base = "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; frame-ancestors 'self'";

        return $mime === 'application/pdf'
            ? $base."; object-src 'self'; base-uri 'none'; form-action 'none'"
            : $base.'; sandbox';
    }
}
