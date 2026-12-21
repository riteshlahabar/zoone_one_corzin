<?php

declare(strict_types=1);

namespace App\Support;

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

    public static function orPlaceholder(?string $path): string
    {
        return self::for($path) ?? asset(self::PLACEHOLDER);
    }
}
