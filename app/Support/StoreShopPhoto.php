<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\SellerDocumentType;
use App\Models\Seller;
use App\Models\SellerDocument;
use Illuminate\Database\Eloquent\Builder;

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
     * The public URL when the store has one, else null (memoised per request).
     * A new photograph is a new row, so its id in the address lets a browser
     * keep the picture without ever showing a replaced one.
     */
    public static function url(int $sellerId): ?string
    {
        if ($sellerId <= 0) {
            return null;
        }

        return once(function () use ($sellerId): ?string {
            $photo = self::query($sellerId)->value('id');

            return $photo === null ? null : route('customer.store.photo', ['id' => $sellerId, 'v' => $photo]);
        });
    }
}
