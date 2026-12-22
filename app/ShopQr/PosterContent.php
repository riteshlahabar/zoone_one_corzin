<?php

declare(strict_types=1);

namespace App\ShopQr;

/**
 * What a shop QR poster says, top to bottom: the marketplace (its logo, else
 * its name), the store's name, the code, the scan line and the link. The one
 * source for the PDF and the PNG, so the two never say different things.
 */
final readonly class PosterContent
{
    public const SCAN_LINE = 'Scan to see our shop and order online';

    /** Store-name size in CSS pixels by name length, so a long name steps down. */
    private const NAME_SIZES = [24 => 36, 45 => 28, 90 => 22];

    private const SMALLEST_NAME_SIZE = 16;

    public function __construct(
        public string $marketplace,
        public string $storeName,
        public string $linkUrl,
        public string $linkLabel,
    ) {}

    public function scanLine(): string
    {
        return self::SCAN_LINE;
    }

    /** The store name's size in CSS pixels on the A4 poster; the PNG scales it up. */
    public function nameSize(): int
    {
        $length = mb_strlen($this->storeName);

        foreach (self::NAME_SIZES as $upTo => $size) {
            if ($length <= $upTo) {
                return $size;
            }
        }

        return self::SMALLEST_NAME_SIZE;
    }
}
