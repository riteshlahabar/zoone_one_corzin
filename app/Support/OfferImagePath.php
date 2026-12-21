<?php

declare(strict_types=1);

namespace App\Support;

use App\Pictures\SmallCopy;
use Illuminate\Support\Facades\Storage;

/**
 * The only shape an offer image path may have: the one
 * SaveCouponImageAction writes — `offers/{sellerId}/offer-<24 hex>.<ext>`.
 *
 * Anything else (another store's folder, `..`, an absolute path, a URL, a
 * different extension) is refused: no URL is built for it and it is never
 * deleted, so a tampered column cannot point the storefront or the disk at
 * a file that is not this store's offer image.
 */
final class OfferImagePath
{
    public const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public static function directory(int $sellerId): string
    {
        return "offers/{$sellerId}";
    }

    /** A random file name, without its extension. */
    public static function newName(): string
    {
        return 'offer-'.bin2hex(random_bytes(12));
    }

    public static function isSafe(?string $path, int $sellerId): bool
    {
        if ($path === null || $path === '' || $sellerId < 1) {
            return false;
        }

        $extensions = implode('|', self::EXTENSIONS);

        return preg_match('#\Aoffers/'.$sellerId.'/offer-[a-f0-9]{24}\.('.$extensions.')\z#', $path) === 1;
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
