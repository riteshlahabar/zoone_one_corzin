<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Turns a stored item photo value into something safe for an <img src>.
 *
 * Two shapes are accepted and nothing else:
 *  - an absolute http(s) URL (older rows, imports), passed through;
 *  - a file SaveItemPhotosAction stored on the public disk, which always
 *    looks like `items/{sellerId}/{random}.{jpg|jpeg|png|webp}`. The strict
 *    pattern means no `..`, no slash tricks and no other folder can pass.
 *
 * Anything else (javascript:, data:, a bare filename) gives null, and the
 * caller draws its placeholder.
 */
final class ItemPhotoUrl
{
    public const FOLDER = 'items';

    private const STORED = '#^items/(\d+)/[A-Za-z0-9]{1,100}\.(?:jpe?g|png|webp)$#';

    public static function for(?string $path): ?string
    {
        $path = trim((string) $path);

        if (preg_match('#^https?://#i', $path) === 1) {
            return $path;
        }

        return self::isStored($path) ? asset('storage/'.$path) : null;
    }

    /**
     * The same photo as a CSS `url("…")` value for an inline background, or
     * null. Quotes, brackets, backslashes and spaces are refused outright so
     * an imported URL can never close the url() and add CSS of its own.
     */
    public static function cssUrl(?string $path): ?string
    {
        $url = self::for($path);

        return $url !== null && preg_match('#^[^"\'()\\\\\s<>;]+$#', $url) === 1 ? 'url("'.$url.'")' : null;
    }

    /** Is this a file our own upload wrote — optionally for this store only? */
    public static function isStored(?string $path, ?int $sellerId = null): bool
    {
        if (! is_string($path) || preg_match(self::STORED, $path, $match) !== 1) {
            return false;
        }

        return $sellerId === null || (int) $match[1] === $sellerId;
    }

    /** Where a store's uploads go on the public disk. */
    public static function folderFor(int $sellerId): string
    {
        return self::FOLDER.'/'.$sellerId;
    }
}
