<?php

declare(strict_types=1);

namespace Modules\Seller\Account\Http\Controllers;

use App\Models\Seller;
use App\ShopQr\QrPng;
use App\ShopQr\ShopLink;
use App\ShopQr\ShopQrPoster;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Modules\Seller\Shell\CurrentStore;

/**
 * The shop QR code as a PNG or a printable A4 PDF. No id in either address:
 * the store is always CurrentStore, so there is nothing to swap for another
 * seller's.
 */
final class ShopQrDownloadController
{
    public function __construct(private readonly CurrentStore $current) {}

    public function png(ShopLink $link, QrPng $qr): Response
    {
        $store = $this->current->orFail();

        return $this->download($qr->render($link->url($store)), 'image/png', $this->fileName($store, 'png'));
    }

    public function pdf(ShopQrPoster $poster): Response
    {
        $store = $this->current->orFail();

        return $this->download($poster->render($store), 'application/pdf', $this->fileName($store, 'pdf'));
    }

    private function download(string $bytes, string $type, string $name): Response
    {
        return response($bytes, 200, [
            'Content-Type' => $type,
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
            // The same address serves whichever store is picked, so never a kept copy.
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** Letters, digits and dashes only, whatever the store is called. */
    private function fileName(Seller $store, string $extension): string
    {
        $name = trim(Str::limit(Str::slug((string) $store->store_name), 60, ''), '-');

        return 'shop-qr-'.($name === '' ? '' : $name.'-').$store->getKey().'.'.$extension;
    }
}
