<?php

declare(strict_types=1);

namespace App\Support\Uploads;

use App\Enums\ItemKind;
use App\Support\BannerImagePath;
use App\Support\CategoryImageUrl;
use App\Support\ItemPhotoUrl;
use App\Support\OfferImagePath;
use App\Support\StoreImagePath;

/**
 * Where an old public-disk path (storage/app/public) lives in public/uploads.
 *
 * Only shapes our own uploaders wrote are recognised, each checked with the
 * same strict pattern the URL helpers use (and the owning store where the
 * folder names one), so a tampered column can never make the move touch a
 * file outside its folder. Item photos move from `items/{id}/` to
 * `products/{id}/` or `services/{id}/`; every other path keeps its name.
 * Null = not ours, leave the row alone.
 */
final class LegacyUploadPath
{
    private const OLD_ITEM = '#\Aitems/(\d+)/([A-Za-z0-9]{1,100}\.(?:jpe?g|png|webp))\z#';

    public static function target(string $target, string $path, ?int $ownerId, ?string $itemKind): ?string
    {
        $owner = (int) $ownerId;

        return match ($target) {
            'items.image_path', 'item_images.path' => self::itemPhoto($path, $owner, $itemKind),
            'sellers.logo_path', 'sellers.cover_path' => StoreImagePath::isSafe($path, $owner) ? $path : null,
            'coupons.image_path' => OfferImagePath::isSafe($path, $owner) ? $path : null,
            'categories.image_path', 'super_categories.image_path' => CategoryImageUrl::isStored($path) ? $path : null,
            'home_banners.image_path' => BannerImagePath::isSafe($path) ? $path : null,
            default => null,
        };
    }

    private static function itemPhoto(string $path, int $sellerId, ?string $itemKind): ?string
    {
        if (ItemPhotoUrl::isStored($path, $sellerId)) {
            return $path;
        }

        if (preg_match(self::OLD_ITEM, $path, $match) !== 1 || (int) $match[1] !== $sellerId) {
            return null;
        }

        return ItemPhotoUrl::folderFor($sellerId, ItemKind::tryFrom((string) $itemKind)).'/'.$match[2];
    }
}
