<?php

declare(strict_types=1);

namespace App\Pictures;

/**
 * What GD does not tell about a JPG: which way up the phone was held (EXIF
 * orientation, 1–8) and whether the file was cut off half-way.
 *
 * Read directly rather than with exif_read_data(), because many hosts run
 * PHP without the exif extension. Every offset is checked against the block it
 * points into; anything missing or malformed means upright and complete, and
 * GD then decides whether it can open the file.
 */
final class JpegFile
{
    private const ORIENTATION_TAG = 0x0112;

    private const CHUNK = 262144;

    private function __construct(
        public readonly int $orientation,
        public readonly bool $isCutShort,
    ) {}

    public static function read(string $path): self
    {
        $file = @fopen($path, 'rb');

        if ($file === false) {
            return new self(1, false);
        }

        try {
            [$tiff, $scanStarts] = self::header($file);

            return new self(
                $tiff === null ? 1 : self::orientationIn($tiff),
                $scanStarts && ! self::hasEnd($file),
            );
        } finally {
            fclose($file);
        }
    }

    /**
     * Walks the segments up to the picture itself.
     *
     * @param  resource  $file
     * @return array{0: ?string, 1: bool} the EXIF block, and whether the picture data was reached
     */
    private static function header($file): array
    {
        $tiff = null;

        if (fread($file, 2) !== "\xFF\xD8") {
            return [null, false];
        }

        // Each segment: FF, marker, then a two-byte length that counts itself.
        while (strlen($head = (string) fread($file, 4)) === 4 && $head[0] === "\xFF") {
            $marker = ord($head[1]);

            // An extra FF before a marker is allowed padding.
            if ($marker === 0xFF) {
                fseek($file, -3, SEEK_CUR);

                continue;
            }

            if ($marker === 0xDA) {
                return [$tiff, true];
            }

            $length = unpack('n', $head, 2)[1] - 2;

            if ($length < 0) {
                break;
            }

            if ($marker === 0xE1 && $length > 14 && $tiff === null) {
                $data = (string) fread($file, $length);
                $tiff = str_starts_with($data, "Exif\0\0") ? substr($data, 6) : null;

                continue;
            }

            fseek($file, $length, SEEK_CUR);
        }

        return [$tiff, false];
    }

    /**
     * Inside picture data FF is always followed by 00 or a restart marker, so
     * FF D9 there can only be the end marker.
     *
     * @param  resource  $file
     */
    private static function hasEnd($file): bool
    {
        $last = '';

        while (($chunk = (string) fread($file, self::CHUNK)) !== '') {
            if (str_contains($last.$chunk, "\xFF\xD9")) {
                return true;
            }

            $last = substr($chunk, -1);
        }

        return false;
    }

    private static function orientationIn(string $tiff): int
    {
        [$short, $long] = match (substr($tiff, 0, 2)) {
            'II' => ['v', 'V'],
            'MM' => ['n', 'N'],
            default => [null, null],
        };

        if ($short === null || strlen($tiff) < 14) {
            return 1;
        }

        $start = unpack($long, $tiff, 4)[1];

        if ($start + 2 > strlen($tiff)) {
            return 1;
        }

        $entries = unpack($short, $tiff, $start)[1];

        for ($i = 0; $i < $entries; $i++) {
            $at = $start + 2 + $i * 12;

            if ($at + 12 > strlen($tiff)) {
                return 1;
            }

            if (unpack($short, $tiff, $at)[1] === self::ORIENTATION_TAG) {
                $value = unpack($short, $tiff, $at + 8)[1];

                return $value >= 1 && $value <= 8 ? $value : 1;
            }
        }

        return 1;
    }
}
