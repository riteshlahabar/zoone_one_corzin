<?php

declare(strict_types=1);

namespace Tests\Smoke\Concerns;

use GdImage;
use Illuminate\Http\UploadedFile;

/** Real pictures for the upload tests, drawn with GD. */
trait MakesPictures
{
    /** A detailed picture that does not compress well; the top left corner is red. */
    private function detailed(int $width, int $height, int $seed = 7): GdImage
    {
        mt_srand($seed);
        $tile = imagecreatetruecolor(256, 256);

        for ($x = 0; $x < 256; $x++) {
            for ($y = 0; $y < 256; $y++) {
                imagesetpixel($tile, $x, $y, mt_rand(0, 0xFFFFFF));
            }
        }

        $image = imagecreatetruecolor($width, $height);
        imagesettile($image, $tile);
        imagefilledrectangle($image, 0, 0, $width, $height, IMG_COLOR_TILED);
        imagefilledrectangle($image, 0, 0, intdiv($width, 4), intdiv($height, 4), 0xE00000);

        return $image;
    }

    private function bytesOf(GdImage $image, string $format, int $quality = -1): string
    {
        ob_start();
        match ($format) {
            'jpg' => imagejpeg($image, null, $quality),
            'png' => imagepng($image, null, $quality),
            'webp' => imagewebp($image, null, $quality),
        };

        return (string) ob_get_clean();
    }

    private function upload(string $name, string $bytes): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $bytes);
    }

    /** A JPG as a phone writes it: held upright, stored on its side, with a GPS-like text. */
    private function phonePhoto(GdImage $image, int $orientation, string $byteOrder = 'MM', int $quality = 92): string
    {
        [$short, $long] = $byteOrder === 'MM' ? ['n', 'N'] : ['v', 'V'];
        $entry = pack($short, 0x0112).pack($short, 3).pack($long, 1).pack($short, $orientation).pack($short, 0);
        $tiff = $byteOrder.pack($short, 42).pack($long, 8).pack($short, 1).$entry.pack($long, 0).'GPS-18.5204N-73.8567E';
        $segment = "Exif\0\0".$tiff;

        return "\xFF\xD8\xFF\xE1".pack('n', strlen($segment) + 2).$segment.substr($this->bytesOf($image, 'jpg', $quality), 2);
    }

    /** A valid PNG header claiming a size its few bytes do not hold. */
    private function pngClaiming(int $width, int $height): string
    {
        $chunk = fn (string $type, string $data): string => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));

        return "\x89PNG\r\n\x1A\n".$chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0))
            .$chunk('IDAT', (string) gzcompress(str_repeat("\0", 1000))).$chunk('IEND', '');
    }

    /** A JPG with a right header and no picture: it passes every check, then GD cannot open it. */
    private function jpgClaiming(int $width, int $height): string
    {
        return "\xFF\xD8\xFF\xC0\x00\x11\x08".pack('nn', $height, $width)."\x03\x01\x22\x00\x02\x11\x01\x03\x11\x01\xFF\xDA\x00\x08\x01\x01\x00\x00\x3F\x00\xFF\xD9";
    }
}
