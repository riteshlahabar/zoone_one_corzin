<?php

declare(strict_types=1);

namespace App\Support;

use App\Pictures\SmallCopy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Turns a stored category / super-category image path into an <img src>.
 *
 * Only files SaveCategoryImageAction wrote are accepted: they always look
 * like `categories/{random}.{jpg|jpeg|png|webp}` or the same under
 * `super-categories/` (public disk = public/uploads). No URL, no `..`, no other folder or host can pass —
 * anything else gives null and the caller draws the placeholder.
 */
final class CategoryImageUrl
{
    public const CATEGORY_FOLDER = 'categories';

    public const PLACEHOLDER = 'assets/customer/placeholder.svg';

    private const STORED = '#\A(?:categories|super-categories)/[A-Za-z0-9]{1,100}\.(?:jpe?g|png|webp)\z#';

    public static function for(?string $path): ?string
    {
        return self::isStored($path) ? Storage::disk('public')->url((string) $path) : null;
    }

    /** The image, or the neutral storefront placeholder. */
    public static function orPlaceholder(?string $path): string
    {
        return self::for($path) ?? asset(self::PLACEHOLDER);
    }

    /** For a tile or icon: the small copy, or the full image while it has none. */
    public static function small(?string $path): ?string
    {
        return self::isStored($path) ? SmallCopy::url((string) $path) : null;
    }

    public static function smallOrPlaceholder(?string $path): string
    {
        return self::small($path) ?? asset(self::PLACEHOLDER);
    }

    public static function isStored(?string $path): bool
    {
        return is_string($path) && preg_match(self::STORED, $path) === 1;
    }

    /** Public-disk folder for this record's uploads. */
    public static function folderFor(Model $record): string
    {
        return self::CATEGORY_FOLDER;
    }
}
