<?php

declare(strict_types=1);

namespace App\Pictures;

use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * The small copy kept beside a public photo, for lists and cards.
 *
 * Its name is the photo's own with `.small.` and its type, so no column holds
 * it: `products/5/abc.jpg` has `products/5/abc.small.webp`. No stored photo
 * has a dot in its name, so a copy can never be taken for an original, and no
 * original can be overwritten by a copy. Only paths our own uploads write get
 * one; anything else, private pictures included, is left alone.
 *
 * A copy may always be missing: the full photo is then served.
 */
final class SmallCopy
{
    private const DISK = 'public';

    /** Folder on the public disk => does it hold one folder for each store? */
    private const FOLDERS = [
        'products' => true, 'services' => true, 'stores' => true, 'offers' => true,
        'categories' => false, 'super-categories' => false, 'banners' => false, 'places' => false,
    ];

    /** WebP first: the only one there is on a server that can write it, so a lookup is one file check. */
    private const EXTENSIONS = ['webp', 'jpg', 'png'];

    /** Web address of the copy, or of the photo itself while it has none. The caller has checked the path. */
    public static function url(string $path): string
    {
        return Storage::disk(self::DISK)->url(self::existing($path) ?? $path);
    }

    /** The copy's path when its file is there. A plain file check: no query, no directory listing. */
    public static function existing(string $path): ?string
    {
        foreach (self::names($path) as $name) {
            if (is_file(Storage::disk(self::DISK)->path($name))) {
                return $name;
            }
        }

        return null;
    }

    /**
     * The same paths and every name their copies may have, for a delete:
     * deleting a file that is not there is not an error.
     *
     * @param  string|iterable<string|null>  $paths
     * @return list<string>
     */
    public static function with(string|iterable $paths): array
    {
        $all = [];

        foreach (is_string($paths) ? [$paths] : $paths as $path) {
            if (is_string($path) && $path !== '') {
                array_push($all, $path, ...self::names($path));
            }
        }

        return $all;
    }

    /**
     * Writes the copy beside its photo. It gets its name only when whole, so a
     * stopped run never leaves half a picture. False when it could not be
     * written; the photo is not touched either way.
     */
    public static function save(string $path, ReducedPicture $copy): bool
    {
        if (self::purposeOf($path) === null) {
            return false;
        }

        $disk = Storage::disk(self::DISK);
        $name = self::name($path, $copy->extension);

        try {
            return $disk->put($name.'.part', $copy->bytes) && $disk->move($name.'.part', $name);
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    /** What a stored photo is for, from its folder; null when it is not an original of ours. */
    public static function purposeOf(string $path): ?PicturePurpose
    {
        if (preg_match('#\A([a-z-]+)/(\d+/)?([A-Za-z0-9_-]{1,110})\.(?:jpe?g|png|webp)\z#', $path, $match) !== 1
            || ! isset(self::FOLDERS[$match[1]]) || self::FOLDERS[$match[1]] !== ($match[2] !== '')) {
            return null;
        }

        return match ($match[1]) {
            'stores' => str_starts_with($match[3], 'cover-') ? PicturePurpose::StoreCover : PicturePurpose::StoreLogo,
            'offers' => PicturePurpose::Coupon,
            'categories', 'super-categories' => PicturePurpose::Category,
            'banners' => PicturePurpose::BannerDesktop,
            default => PicturePurpose::ItemPhoto,
        };
    }

    /** @return iterable<string> every stored original, one folder in memory at a time */
    public static function originals(): iterable
    {
        $disk = Storage::disk(self::DISK);

        foreach (self::FOLDERS as $folder => $perStore) {
            foreach ($perStore ? $disk->directories($folder) : [$folder] as $directory) {
                foreach ($disk->files($directory) as $path) {
                    if (self::purposeOf($path) !== null) {
                        yield $path;
                    }
                }
            }
        }
    }

    /** @return list<string> */
    private static function names(string $path): array
    {
        return self::purposeOf($path) === null ? []
            : array_map(fn (string $extension): string => self::name($path, $extension), self::EXTENSIONS);
    }

    private static function name(string $path, string $extension): string
    {
        return substr($path, 0, (int) strrpos($path, '.')).'.small.'.$extension;
    }
}
