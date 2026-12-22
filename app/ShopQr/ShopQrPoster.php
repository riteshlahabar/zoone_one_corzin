<?php

declare(strict_types=1);

namespace App\ShopQr;

use Barryvdh\DomPDF\Facade\Pdf;

/** The one-page A4 poster a seller prints and sticks in the shop. */
final class ShopQrPoster
{
    public function __construct(
        private readonly QrPng $qr,
        private readonly PosterLogo $logo,
    ) {}

    /** PDF bytes, made on request and kept nowhere. */
    public function render(PosterContent $content): string
    {
        return Pdf::loadView('shop-qr.poster', [
            'content' => $content,
            'qr' => 'data:image/png;base64,'.base64_encode($this->qr->render($content->linkUrl)),
            'logo' => $this->logo->dataUri(),
        ])->setPaper('a4')->output();
    }
}
