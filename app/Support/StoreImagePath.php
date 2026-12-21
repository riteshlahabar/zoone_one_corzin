<?php

declare(strict_types=1);

namespace App\Support;

use App\Pictures\SmallCopy;
use Illuminate\Support\Facades\Storage;

/**
 * The only shape a store logo / cover path may have: the one
 * UpdateStoreStorefrontAction writes — `stores/{sellerId}/logo-<random>.<ext>`
 * or `cover-<random>`, on the public disk (public/uploads).
 *
 * Anything else (another store's folder, `..`, a URL, another extension)
 * gets no URL and is never deleted.
 */
final class StoreImagePath
{
    public static function directory(int $sellerId): string
    {
        return "stores/{$sellerId}";
    }

    public static function isSafe(?string $path, int $sellerId): bool
    {
        return is_string($path) && $sellerId > 0
            && preg_match('#\Astores/'.$sellerId.'/(?:logo|cover)-[A-Za-z0-9]{1,64}\.(?:jpe?g|png|webp)\z#', $path) === 1;
    }

    /** Public URL for a safe path; null for a missing or unsafe one. */
    public static function url(?string $path, int $sellerId): ?string
    {
        return self::isSafe($path, $sellerId) ? Storage::disk('public')->url((string) $path) : null;
    }

    /** For a card: the small copy, or the full image while it has none. */
    public static function smallUrl(?string $path, int $sellerId): ?string
    {
        return self::isSafe($path, $sellerId) ? SmallCopy::url((string) $path) : null;
    }
}
