<?php

declare(strict_types=1);

namespace App\Pictures;

use App\Exceptions\PictureRefusedException;

/**
 * Turns a picture file into one under 1 MB, upright, at the size its purpose
 * needs and without camera details. The source file is only read.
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

            return $this->encoder->encode($image, $type, $purpose);
        });
    }

    private function allowTime(): void
    {
        if ((int) ini_get('max_execution_time') > 0 && function_exists('set_time_limit')) {
            @set_time_limit(self::SECONDS);
        }
    }
}
