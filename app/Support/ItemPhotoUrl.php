<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\ItemKind;
use App\Models\Item;
use App\Pictures\SmallCopy;
use Illuminate\Support\Facades\Storage;

/**
 * Turns a stored item photo value into something safe for an <img src>.
 *
 * Two shapes are accepted and nothing else:
 *  - an absolute http(s) URL (older rows, imports), passed through;
 *  - a file SaveItemPhotosAction stored on the public disk
 *    (public/uploads), which always looks like
 *    `products/{sellerId}/{random}.{ext}` or `services/{sellerId}/…`.
 *    The strict pattern means no `..`, no slash tricks and no other
 *    folder can pass.
 *
 * Anything else (javascript:, data:, a bare filename) gives null, and the
 * caller draws its placeholder.
 */
final class ItemPhotoUrl
{
    public const FOLDER = 'products';

    public const SERVICE_FOLDER = 'services';

    private const STORED = '#\A(?:products|services)/(\d+)/[A-Za-z0-9]{1,100}\.(?:jpe?g|png|webp)\z#';

    public static function for(?string $path): ?string
    {
        $path = trim((string) $path);

        if (preg_match('#^https?://#i', $path) === 1) {
            return $path;
        }

        return self::isStored($path) ? Storage::disk('public')->url($path) : null;
    }

    /** For a list or card: the small copy, or the full photo while it has none. */
    public static function small(?string $path): ?string
    {
        $path = trim((string) $path);

        return self::isStored($path) ? SmallCopy::url($path) : self::for($path);
    }

    /** forItem() for a list or card. */
    public static function smallForItem(?Item $item): ?string
    {
        return self::small($item?->image_path)
            ?? ($item !== null && $item->relationLoaded('parent') ? self::small($item->parent?->image_path) : null);
    }

    /**
     * An item's photo URL, or null. A variant (5 kg, 2 L…) often has no
     * photo of its own, so it borrows its product's — only when the parent
     * is already loaded, so a list of lines never fires a query per line.
     */
    public static function forItem(?Item $item): ?string
    {
        if ($item === null) {
            return null;
        }

        $parent = $item->relationLoaded('parent') ? $item->parent : null;

        return self::for($item->image_path) ?? self::for($parent?->image_path);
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

    /** Where a store's product (or service) photos go on the public disk. */
    public static function folderFor(int $sellerId, ?ItemKind $kind = null): string
    {
        return ($kind === ItemKind::Service ? self::SERVICE_FOLDER : self::FOLDER).'/'.$sellerId;
    }
}
