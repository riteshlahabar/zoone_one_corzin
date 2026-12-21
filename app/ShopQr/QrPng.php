<?php

declare(strict_types=1);

namespace App\ShopQr;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * Draws one text as a QR code: black on white, with the full four-module quiet
 * zone and error correction Q, so about a quarter of a worn sticker may be
 * unreadable. Whole pixels per module, so the edges stay sharp in print.
 */
final class QrPng
{
    private const MIN_SIDE = 1200;

    private const QUIET_ZONE = 4;

    /** PNG bytes of a square picture at least MIN_SIDE pixels wide. */
    public function render(string $text): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => false,
            'eccLevel' => EccLevel::Q,
            'addQuietzone' => true,
            'quietzoneSize' => self::QUIET_ZONE,
            'imageTransparent' => false,
        ]);

        $matrix = (new QRCode($options))->addByteSegment($text)->getQRMatrix();
        $options->scale = (int) ceil(self::MIN_SIDE / $matrix->getSize());

        return (new QRCode($options))->renderMatrix($matrix);
    }
}
