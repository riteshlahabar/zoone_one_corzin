<?php

declare(strict_types=1);

namespace Modules\Customer\Http\Controllers;

use App\Models\Seller;
use App\Support\StoreShopPhoto;
use Illuminate\Http\Request;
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
 *
 * `?small=1` (cards and lists) sends the small copy kept beside the paper, after
 * the same checks; while that is missing or broken, the photo itself.
 *
 * It goes through PHP because the paper is on the private disk with the other
 * KYC files. To keep that cheap a browser keeps the picture: for a month under
 * the versioned address the cards use, otherwise it asks each time and gets a
 * 304 without the file being read. Private, so no shared cache holds a photo
 * after its store stops trading; the checks above run on every request.
 */
final class StoreShopPhotoController
{
    public function __invoke(Request $request, int $id): Response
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

        $wantsSmall = $request->boolean('small');
        $small = $wantsSmall ? StoreShopPhoto::smallFile($photo) : null;
        $path = $small['path'] ?? $photo->path;

        // The full photo standing in for a missing copy is not kept: the copy may be made later.
        $keep = $request->query('v') === (string) $photo->id && $wantsSmall === ($small !== null);

        $caching = [
            'Cache-Control' => $keep ? 'private, max-age=2592000, immutable' : 'private, no-cache',
            'ETag' => '"'.hash('xxh128', $photo->id.'|'.$path).'"',
        ];

        $unchanged = response('', 200, $caching);

        if ($unchanged->isNotModified($request)) {
            return $unchanged;
        }

        return $disk->response($path, 'shop-photo', $caching + [
            'Content-Type' => $small['mime'] ?? $photo->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ], 'inline');
    }
}
