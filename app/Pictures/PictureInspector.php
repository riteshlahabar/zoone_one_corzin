<?php

declare(strict_types=1);

namespace App\Pictures;

use App\Exceptions\PictureRefusedException;

/**
 * Reads only a picture's header and decides whether it is safe to open: a
 * real JPG, PNG or WebP that this server can decode, with no more pixels than
 * the memory allows. Nothing is decoded here, so a tiny file that claims a
 * huge size ("decompression bomb") is refused before it costs anything.
 */
final class PictureInspector
{
    /** A 50 megapixel phone photo, whatever the memory. */
    public const MAX_PIXELS = 52_000_000;

    /** GD's reader for each accepted type, and its gd_info() key. */
    private const FORMATS = [
        IMAGETYPE_JPEG => ['JPG', 'JPEG Support', 'imagecreatefromjpeg'],
        IMAGETYPE_PNG => ['PNG', 'PNG Support', 'imagecreatefrompng'],
        IMAGETYPE_WEBP => ['WebP', 'WebP Support', 'imagecreatefromwebp'],
    ];

    /** @param  array<string, mixed>|null  $gd  gd_info(), or null to ask this server */
    public function __construct(
        private readonly MemoryBudget $memory,
        private readonly ?array $gd = null,
    ) {}

    /**
     * @return array{width: int, height: int, type: int}
     *
     * @throws PictureRefusedException
     */
    public function inspect(string $path, PicturePurpose $purpose): array
    {
        $size = is_file($path) ? @getimagesize($path) : false;

        if ($size === false || ! isset(self::FORMATS[$size[2]]) || ($size[2] === IMAGETYPE_WEBP && ! $purpose->allowsWebp())) {
            throw PictureRefusedException::notAPicture($purpose->allowsWebp());
        }

        [$width, $height, $type] = $size;
        [$name, $support, $reader] = self::FORMATS[$type];
        $gd = $this->gd ?? (function_exists('gd_info') ? gd_info() : []);

        if (empty($gd[$support]) || ! function_exists($reader)) {
            throw PictureRefusedException::serverCannot($name);
        }

        if ($width < 1 || $height < 1) {
            throw PictureRefusedException::unreadable();
        }

        $free = $this->memory->available();

        if ($width * $height > self::MAX_PIXELS
            || ($free !== null && $this->bytesNeeded($path, $width, $height, $type, $purpose) > $free)) {
            throw PictureRefusedException::tooManyPixels($width, $height);
        }

        // GD would open it and fill the missing part with grey.
        if ($type === IMAGETYPE_JPEG && JpegFile::read($path)->isCutShort) {
            throw PictureRefusedException::unreadable();
        }

        return ['width' => $width, 'height' => $height, 'type' => $type];
    }

    /**
     * Peak memory to reduce it: GD holds 4 bytes a pixel, and its PNG reader
     * a second full copy. Then the reduced canvas, twice while it is rotated,
     * and room for the encoded file.
     */
    private function bytesNeeded(string $path, int $width, int $height, int $type, PicturePurpose $purpose): int
    {
        $scale = min(1, $purpose->maxSide() / max($width, $height));
        $canvas = (int) ceil($width * $scale * $height * $scale) * 4;
        $perPixel = $type === IMAGETYPE_PNG ? 8 : 4;

        return (int) ($width * $height * $perPixel * 1.03) + 2 * $canvas + (int) filesize($path) + 6 * 1024 * 1024;
    }
}
