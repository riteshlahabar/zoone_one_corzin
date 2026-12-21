<?php

declare(strict_types=1);

namespace App\Pictures;

use App\Exceptions\PictureRefusedException;
use GdImage;

/**
 * Writes a canvas as a new file under the size limit: the quality goes down in
 * steps, and only then the picture is made smaller. The bytes are always
 * GD's own, so camera details such as the GPS position are never carried over.
 *
 * A JPG stays a JPG and a WebP a WebP. A PNG stays a PNG when it fits (logos,
 * screenshots); a larger one becomes a WebP if it is transparent, else a JPG.
 */
final class PictureEncoder
{
    /** Every stored picture is under 1 MB, counted either way (1000 or 1024). */
    public const MAX_BYTES = 999_999;

    private const QUALITY_STEP = 7;

    private const SHRINK = 0.85;

    /** Qualities tried for a small copy; the last is used whatever its size. */
    private const SMALL_QUALITIES = [80, 72, 64, 56];

    /** @param  bool|null  $webp  can GD write WebP? Null asks this server. */
    public function __construct(private readonly PictureCanvas $canvas, private readonly ?bool $webp = null) {}

    public function encode(GdImage $image, int $sourceType, PicturePurpose $purpose, int $maxBytes = self::MAX_BYTES): ReducedPicture
    {
        $transparent = $sourceType !== IMAGETYPE_JPEG && $this->canvas->hasTransparency($image);

        if ($sourceType === IMAGETYPE_PNG && strlen($bytes = $this->write($image, 'png', 6)) <= $maxBytes) {
            return $this->result($image, $bytes, 'png');
        }

        unset($bytes);
        $webp = $purpose->allowsWebp() && function_exists('imagewebp')
            && ($sourceType === IMAGETYPE_WEBP || $transparent);

        if ($transparent && ! $webp) {
            $image = $this->canvas->onWhite($image);
        }

        return $this->lossy($image, $webp ? 'webp' : 'jpg', $purpose, $maxBytes);
    }

    /**
     * The small copy: WebP, which keeps transparency, or without it a PNG for
     * a transparent picture and a JPG for any other. Never made smaller than
     * it was drawn.
     */
    public function encodeSmall(GdImage $image, PicturePurpose $purpose): ReducedPicture
    {
        $webp = $this->webp ?? (function_exists('imagewebp') && (imagetypes() & IMG_WEBP) !== 0);

        if (! $webp && $this->canvas->hasTransparency($image)) {
            return $this->result($image, $this->write($image, 'png', 9), 'png');
        }

        $extension = $webp ? 'webp' : 'jpg';

        foreach (self::SMALL_QUALITIES as $quality) {
            if (strlen($bytes = $this->write($image, $extension, $quality)) <= $purpose->smallBytes()) {
                break;
            }
        }

        return $this->result($image, $bytes, $extension);
    }

    private function lossy(GdImage $image, string $extension, PicturePurpose $purpose, int $maxBytes): ReducedPicture
    {
        [$best, $lowest] = $purpose->qualityRange();

        while (true) {
            for ($quality = $best; $quality >= $lowest; $quality -= self::QUALITY_STEP) {
                $bytes = $this->write($image, $extension, $quality);

                if (strlen($bytes) <= $maxBytes) {
                    return $this->result($image, $bytes, $extension);
                }
            }

            $side = max(imagesx($image), imagesy($image));

            if ($side < 100) {
                throw PictureRefusedException::unreadable();
            }

            $image = $this->canvas->fit($image, (int) ($side * self::SHRINK));
        }
    }

    private function write(GdImage $image, string $extension, int $quality): string
    {
        ob_start();

        try {
            if ($extension === 'jpg') {
                $done = imagejpeg($image, null, $quality);
            } else {
                imagealphablending($image, false);
                imagesavealpha($image, true);
                $done = $extension === 'png' ? imagepng($image, null, $quality) : imagewebp($image, null, $quality);
            }
        } finally {
            $bytes = (string) ob_get_clean();
        }

        return $done && $bytes !== '' ? $bytes : throw PictureRefusedException::unreadable();
    }

    private function result(GdImage $image, string $bytes, string $extension): ReducedPicture
    {
        return new ReducedPicture($bytes, $extension, imagesx($image), imagesy($image));
    }
}
