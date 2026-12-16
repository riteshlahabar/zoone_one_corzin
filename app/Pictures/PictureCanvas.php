<?php

declare(strict_types=1);

namespace App\Pictures;

use App\Exceptions\PictureRefusedException;
use GdImage;

/** The GD work on pixels: open a file, make it smaller, turn it upright, look for transparency. */
final class PictureCanvas
{
    /** Opens an inspected file; one GD cannot read is refused, never an error page. */
    public function open(string $path, int $type): GdImage
    {
        // GD also warns about harmless oddities; only its result counts.
        set_error_handler(static fn (): bool => true);

        try {
            $image = match ($type) {
                IMAGETYPE_JPEG => imagecreatefromjpeg($path),
                IMAGETYPE_PNG => imagecreatefrompng($path),
                IMAGETYPE_WEBP => imagecreatefromwebp($path),
                default => false,
            };
        } finally {
            restore_error_handler();
        }

        if (! $image instanceof GdImage) {
            throw PictureRefusedException::unreadable();
        }

        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }

        return $image;
    }

    /** A copy whose longest side is at most $maxSide, in proportion; never larger than the source. */
    public function fit(GdImage $image, int $maxSide): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $maxSide / max($width, $height));

        if ($scale >= 1) {
            return $image;
        }

        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));
        $copy = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($copy, false);
        imagecopyresampled($copy, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        return $copy;
    }

    /** Applies an EXIF orientation to the pixels, as the file that is written carries none. */
    public function upright(GdImage $image, int $orientation): GdImage
    {
        // imagerotate() turns anticlockwise.
        $degrees = match ($orientation) {
            3, 4 => 180,
            5, 6 => 270,
            7, 8 => 90,
            default => 0,
        };

        if ($degrees !== 0) {
            $image = imagerotate($image, $degrees, 0) ?: $image;
        }

        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }

        return $image;
    }

    public function hasTransparency(GdImage $image): bool
    {
        $width = imagesx($image);
        $height = imagesy($image);

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                if ((imagecolorat($image, $x, $y) >> 24) !== 0) {
                    return true;
                }
            }
        }

        return false;
    }

    public function onWhite(GdImage $image): GdImage
    {
        $page = imagecreatetruecolor(imagesx($image), imagesy($image));
        imagefill($page, 0, 0, 0xFFFFFF);
        imagealphablending($page, true);
        imagecopy($page, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));

        return $page;
    }
}
