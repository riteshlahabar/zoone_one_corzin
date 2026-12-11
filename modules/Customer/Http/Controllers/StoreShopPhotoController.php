<?php

declare(strict_types=1);

namespace Modules\Customer\Http\Controllers;

use App\Models\Seller;
use App\Support\StoreShopPhoto;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * `/stores/{id}/photo` — the store's picture on the storefront when the
 * seller set no cover in Storefront settings: the "Shop photograph" KYC
 * paper, which exists for exactly this ("a photo of the shopfront, for the
 * storefront listing").
 *
 * Only a trading (publicly listed) store, only the ShopPhoto type and only a
 * JPG/PNG/WEBP are ever streamed; the path comes from the database, never the
 * request, so no other KYC paper is reachable. Anything else falls back to
 * the neutral placeholder.
 */
final class StoreShopPhotoController
{
    public function __invoke(int $id): Response
    {
        $placeholder = redirect()->to(asset('assets/customer/placeholder.svg'));

        if (! Seller::query()->trading()->whereKey($id)->exists()) {
            return $placeholder;
        }

        $photo = StoreShopPhoto::query($id)->first();

        $disk = Storage::disk('local');

        if ($photo === null || ! $disk->exists($photo->path)) {
            return $placeholder;
        }

        return $disk->response($photo->path, 'shop-photo', [
            'Content-Type' => $photo->mime,
            'Cache-Control' => 'public, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ], 'inline');
    }
}
