<?php

declare(strict_types=1);

namespace App\Pictures;

use App\Exceptions\PictureRefusedException;
use GdImage;

/** Draws the small copy of a public photo. Writes nothing; SmallCopy stores it. */
final class SmallCopyMaker
{
    /** A copy that saves less than this share is not worth a second file. */
    private const WORTH = 0.9;

    public function __construct(
        private readonly MemoryBudget $memory,
        private readonly PictureInspector $inspector,
        private readonly PictureCanvas $canvas,
        private readonly PictureEncoder $encoder,
    ) {}

    /**
     * @param  GdImage  $image  the photo, upright
     * @param  int  $bytes  size of the full photo's file
     * @return ReducedPicture|null null when the purpose has no copy or the photo is small as it is
     */
    public function from(GdImage $image, int $bytes, PicturePurpose $purpose): ?ReducedPicture
    {
        $side = $purpose->smallSide();

        if ($side === null || self::isSmall(imagesx($image), imagesy($image), $bytes, $purpose)) {
            return null;
        }

        return $this->draw($this->canvas->fit($image, $side), $bytes, $purpose);
    }

    /**
     * The copy of a photo already stored; the file is only read.
     *
     * @throws PictureRefusedException when the file is damaged or no picture
     */
    public function fromFile(string $path, PicturePurpose $purpose): ?ReducedPicture
    {
        return $this->memory->raisedFor(function () use ($path, $purpose): ?ReducedPicture {
            ['width' => $width, 'height' => $height, 'type' => $type] = $this->inspector->inspect($path, $purpose);
            $bytes = (int) filesize($path);

            if ($purpose->smallSide() === null || self::isSmall($width, $height, $bytes, $purpose)) {
                return null;
            }

            $image = $this->canvas->fit($this->canvas->open($path, $type), $purpose->smallSide());

            if ($type === IMAGETYPE_JPEG) {
                $image = $this->canvas->upright($image, JpegFile::read($path)->orientation);
            }

            return $this->draw($image, $bytes, $purpose);
        });
    }

    private function draw(GdImage $image, int $bytes, PicturePurpose $purpose): ?ReducedPicture
    {
        $copy = $this->encoder->encodeSmall($image, $purpose);

        return $copy->size() < $bytes * self::WORTH ? $copy : null;
    }

    private static function isSmall(int $width, int $height, int $bytes, PicturePurpose $purpose): bool
    {
        return max($width, $height) <= $purpose->smallSide() && $bytes <= $purpose->smallBytes();
    }
}
