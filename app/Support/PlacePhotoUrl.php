<?php

declare(strict_types=1);

namespace App\Support;

use App\Pictures\SmallCopy;
use Illuminate\Support\Facades\Storage;

/**
 * The only shape a nearby place's photo path may have: the one
 * SavePlaceAction writes, `places/<random>.<ext>` on the public disk.
 */
final class PlacePhotoUrl
{
    public const DISK = 'public';

    public const DIR = 'places';

    public const PLACEHOLDER = 'assets/customer/placeholder.svg';

    public static function isSafe(?string $path): bool
    {
        return is_string($path) && preg_match('#\A'.self::DIR.'/[A-Za-z0-9]{1,100}\.(?:jpe?g|png|webp)\z#', $path) === 1;
    }

    public static function for(?string $path): ?string
    {
        return self::isSafe($path) ? Storage::disk(self::DISK)->url((string) $path) : null;
    }

    /** For a card or thumbnail: the small copy, or the full photo while it has none. */
    public static function smallOrPlaceholder(?string $path): string
    {
        return self::isSafe($path) ? SmallCopy::url((string) $path) : asset(self::PLACEHOLDER);
    }

    public static function orPlaceholder(?string $path): string
    {
        return self::for($path) ?? asset(self::PLACEHOLDER);
    }
}
