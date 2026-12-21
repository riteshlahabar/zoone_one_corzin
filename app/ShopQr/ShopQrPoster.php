<?php

declare(strict_types=1);

namespace App\ShopQr;

use App\Models\Seller;
use App\Support\BusinessName;
use Barryvdh\DomPDF\Facade\Pdf;

/** The one-page A4 poster a seller prints and sticks in the shop. */
final class ShopQrPoster
{
    public function __construct(
        private readonly ShopLink $link,
        private readonly QrPng $qr,
        private readonly PosterLogo $logo,
    ) {}

    /** PDF bytes, made on request and kept nowhere. */
    public function render(Seller $store): string
    {
        return Pdf::loadView('shop-qr.poster', [
            'storeName' => (string) $store->store_name,
            'linkLabel' => $this->link->label($store),
            'qr' => 'data:image/png;base64,'.base64_encode($this->qr->render($this->link->url($store))),
            'logo' => $this->logo->dataUri(),
            'marketplace' => BusinessName::current(),
        ])->setPaper('a4')->output();
    }
}
