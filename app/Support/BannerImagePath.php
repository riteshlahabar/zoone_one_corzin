<?php

declare(strict_types=1);

namespace App\Support;

use App\Pictures\SmallCopy;
use Illuminate\Support\Facades\Storage;

/**
 * The only shape a home or page banner image path may have: the one the
 * Save…BannerActions write — `banners/<random>.<ext>` on the public disk
 * (public/uploads). Anything else draws the placeholder instead.
 */
final class BannerImagePath
{
    public const DIR = 'banners';

    public const PLACEHOLDER = 'assets/customer/placeholder.svg';

    public static function isSafe(?string $path): bool
    {
        return is_string($path) && preg_match('#\A'.self::DIR.'/[A-Za-z0-9_-]{1,100}\.(?:jpe?g|png|webp)\z#', $path) === 1;
    }

    /** URL of the phone-width copy; null while there is none, and the caller shows the banner itself. */
    public static function smallUrl(?string $path): ?string
    {
        $copy = self::isSafe($path) ? SmallCopy::existing((string) $path) : null;

        return $copy === null ? null : Storage::disk('public')->url($copy);
    }

    /** Public URL of a safe path, else the storefront placeholder. */
    public static function urlOrPlaceholder(?string $path): string
    {
        return self::isSafe($path) ? Storage::disk('public')->url((string) $path) : asset(self::PLACEHOLDER);
    }
}
