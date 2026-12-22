<?php

declare(strict_types=1);

namespace App\WhatsApp\Data;

/**
 * The QR image to scan, or why there is none. The image is checked to be a
 * base64 PNG data URL before it is kept, so nothing else the engine might
 * return can reach an <img src>.
 */
final readonly class QrCode
{
    private function __construct(
        public ?string $imageDataUrl,
        public bool $alreadyConnected,
    ) {}

    public static function image(string $dataUrl): self
    {
        return new self(self::isPngDataUrl($dataUrl) ? $dataUrl : null, false);
    }

    public static function connected(): self
    {
        return new self(null, true);
    }

    public static function none(): self
    {
        return new self(null, false);
    }

    public static function isPngDataUrl(string $value): bool
    {
        return strlen($value) < 200_000
            && preg_match('#^data:image/png;base64,[A-Za-z0-9+/]+={0,2}$#', $value) === 1;
    }
}
