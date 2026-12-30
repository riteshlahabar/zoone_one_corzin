<?php

declare(strict_types=1);

namespace App\Trader;

use App\Pictures\SmallCopy;
use App\Support\ItemPhotoUrl;
use App\Support\PlacePhotoUrl;
use Illuminate\Support\Facades\Storage;

/**
 * The photo file of a trader's product. A store's lies with its other product
 * photos, a place's with the place photos; any other path is nobody's.
 */
final class TraderPhoto
{
    public const DISK = 'public';

    public static function folder(TraderOwner $owner): string
    {
        return $owner->isStore() ? ItemPhotoUrl::folderFor((int) $owner->sellerId) : PlacePhotoUrl::DIR;
    }

    public static function isOwn(?string $path, TraderOwner $owner): bool
    {
        return $owner->isStore() ? ItemPhotoUrl::isStored($path, $owner->sellerId) : PlacePhotoUrl::isSafe($path);
    }

    public static function url(?string $path, TraderOwner $owner): ?string
    {
        return self::isOwn($path, $owner) ? Storage::disk(self::DISK)->url((string) $path) : null;
    }

    /** For a list or card. */
    public static function smallUrl(?string $path, TraderOwner $owner): ?string
    {
        return self::isOwn($path, $owner) ? SmallCopy::url((string) $path) : null;
    }

    /** @param  iterable<?string>  $paths  photos no product shows any more */
    public static function delete(iterable $paths, TraderOwner $owner): void
    {
        foreach ($paths as $path) {
            if (self::isOwn($path, $owner)) {
                Storage::disk(self::DISK)->delete(SmallCopy::with((string) $path));
            }
        }
    }
}
