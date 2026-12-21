<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\SellerDocumentType;
use App\Models\Seller;
use App\Models\SellerDocument;
use App\Pictures\SmallCopy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

/**
 * The one definition of a store's public "shop photo": its latest KYC
 * "Shop photograph" paper that is a JPG/PNG/WEBP. Used by Seller::coverUrl()
 * as the fallback when no Storefront cover is set, and by
 * StoreShopPhotoController to stream it. No other KYC paper qualifies.
 */
final class StoreShopPhoto
{
    public const IMAGE_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    /** @return Builder<SellerDocument> */
    public static function query(int $sellerId): Builder
    {
        return SellerDocument::query()
            ->where('seller_account_id', Seller::query()->whereKey($sellerId)->select('seller_account_id'))
            ->where('type', SellerDocumentType::ShopPhoto->value)
            ->whereIn('mime', self::IMAGE_MIMES)
            ->latest('id');
    }

    /**
     * The public URL when the store has one, else null.
     * A new photograph is a new row, so its id in the address lets a browser
     * keep the picture without ever showing a replaced one.
     */
    public static function url(int $sellerId): ?string
    {
        $photo = self::latest($sellerId);

        return $photo === null ? null : route('customer.store.photo', ['id' => $sellerId, 'v' => $photo->id]);
    }

    /** The same for a card: the small copy's address when there is one, else the full photo's. */
    public static function smallUrl(int $sellerId): ?string
    {
        $photo = self::latest($sellerId);

        return $photo === null || SmallCopy::existing((string) $photo->path, 'local') === null
            ? self::url($sellerId)
            : route('customer.store.photo', ['id' => $sellerId, 'v' => $photo->id, 'small' => 1]);
    }

    /**
     * The small copy's file on the private disk, when it is there and is a picture.
     *
     * @return array{path: string, mime: string}|null
     */
    public static function smallFile(SellerDocument $photo): ?array
    {
        $path = $photo->type === SellerDocumentType::ShopPhoto ? SmallCopy::existing((string) $photo->path, 'local') : null;
        $size = $path === null ? false : @getimagesize(Storage::disk('local')->path($path));

        return $size !== false && in_array($size['mime'], self::IMAGE_MIMES, true)
            ? ['path' => $path, 'mime' => $size['mime']] : null;
    }

    /** Read once per request, however many places show the store. */
    private static function latest(int $sellerId): ?SellerDocument
    {
        return $sellerId <= 0 ? null : once(function () use ($sellerId): ?SellerDocument {
            return self::query($sellerId)->first(['id', 'path']);
        });
    }
}
