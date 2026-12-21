<?php

declare(strict_types=1);

namespace App\Pictures;

use App\Exceptions\PictureRefusedException;
use GdImage;

/**
 * Turns a picture file into one under 1 MB, upright, at the size its purpose
 * needs and without camera details, with its small copy when the purpose has
 * one. The source file is only read.
 */
final class PictureReducer
{
    /** Seconds allowed for each picture, so eight photos in one save do not share one limit. */
    private const SECONDS = 60;

    public function __construct(
        private readonly MemoryBudget $memory,
        private readonly PictureInspector $inspector,
        private readonly PictureCanvas $canvas,
        private readonly PictureEncoder $encoder,
        private readonly SmallCopyMaker $small,
    ) {}

    /** @throws PictureRefusedException */
    public function reduce(string $path, PicturePurpose $purpose): ReducedPicture
    {
        $this->allowTime();

        return $this->memory->raisedFor(function () use ($path, $purpose): ReducedPicture {
            ['type' => $type] = $this->inspector->inspect($path, $purpose);

            // Reduced before it is turned, so only the small copy exists twice.
            $image = $this->canvas->fit($this->canvas->open($path, $type), $purpose->maxSide());

            if ($type === IMAGETYPE_JPEG) {
                $image = $this->canvas->upright($image, JpegFile::read($path)->orientation);
            }

            $picture = $this->encoder->encode($image, $type, $purpose);

            return $picture->withSmall($this->smallOf($image, $picture, $purpose));
        });
    }

    /** A copy that cannot be drawn never refuses the upload: the full photo is served instead. */
    private function smallOf(GdImage $image, ReducedPicture $picture, PicturePurpose $purpose): ?ReducedPicture
    {
        try {
            return $this->small->from($image, $picture->size(), $purpose);
        } catch (PictureRefusedException) {
            return null;
        }
    }

    private function allowTime(): void
    {
        if ((int) ini_get('max_execution_time') > 0 && function_exists('set_time_limit')) {
            @set_time_limit(self::SECONDS);
        }
    }
}
