<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams one private upload (KYC paper, FSSAI licence, refund photo) so the
 * viewer popup can show it on our own pages. The caller has already checked
 * that the signed-in person may see the file.
 *
 * Only the types the uploads accept are shown inline; anything else is forced
 * to a download. Never cached, framed by this origin only, and its own CSP
 * stops it running script.
 */
final class PrivateFile
{
    private const INLINE_TYPES = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];

    public static function response(string $path, string $name): StreamedResponse
    {
        $disk = Storage::disk('local');

        abort_unless($disk->exists($path), 404);

        $mime = (string) $disk->mimeType($path);
        $inline = in_array($mime, self::INLINE_TYPES, true);

        return $disk->response($path, self::headerName($path, $name), [
            'Content-Type' => $inline ? $mime : 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Content-Security-Policy' => self::policy($mime),
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
        ], $inline ? 'inline' : 'attachment');
    }

    /**
     * The file name header refuses "/" and "\", so only the part after the
     * last one is used. Not basename(): on Linux it keeps a "\".
     */
    private static function headerName(string $path, string $name): string
    {
        $parts = preg_split('#[/\\\\]+#', $name, -1, PREG_SPLIT_NO_EMPTY);

        return $parts === [] ? 'document.'.pathinfo($path, PATHINFO_EXTENSION) : end($parts);
    }

    /**
     * No script anywhere. Images also get `sandbox`; PDFs cannot, because
     * browsers refuse to run their PDF viewer in a sandboxed document.
     */
    private static function policy(string $mime): string
    {
        $base = "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; frame-ancestors 'self'";

        return $mime === 'application/pdf'
            ? $base."; object-src 'self'; base-uri 'none'; form-action 'none'"
            : $base.'; sandbox';
    }
}
