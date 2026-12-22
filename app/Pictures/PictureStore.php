<?php

declare(strict_types=1);

namespace App\Pictures;

use App\Exceptions\PictureRefusedException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * The one way an uploaded picture reaches a disk. Every Save/Store Action
 * goes through it, so each stored picture is reduced and under 1 MB.
 *
 * The folder comes from the Action and the name is random; nothing the
 * uploader sends (file name, extension, type) chooses a path.
 */
final class PictureStore
{
    /** Largest picture a person may choose. Livewire's own temporary limit is 12 MB. */
    public const MAX_KILOBYTES = 10240;

    /** Shown beside every picture field. */
    public const HINT = 'Up to 10 MB. We reduce it automatically.';

    public function __construct(private readonly PictureReducer $reducer) {}

    /** Reduce and write in one step. Returns the stored path. */
    public function store(UploadedFile $file, PicturePurpose $purpose, string $disk, string $folder): string
    {
        return $this->write($this->prepare($file, $purpose), $disk, $folder);
    }

    /**
     * The reduced picture, not written yet: a save with several pictures
     * prepares them all first, so a refused one leaves no file behind.
     *
     * @throws PictureRefusedException
     */
    public function prepare(UploadedFile $file, PicturePurpose $purpose): ReducedPicture
    {
        try {
            if ((int) $file->getSize() > self::MAX_KILOBYTES * 1024) {
                throw PictureRefusedException::tooLargeFile();
            }

            return $this->reducer->reduce((string) $file->getRealPath(), $purpose);
        } catch (PictureRefusedException $e) {
            throw $e->about($file);
        }
    }

    /**
     * Writes the picture and, when its purpose has one, the small copy beside it (SmallCopy).
     *
     * @param  string|null  $name  file name without extension; random when null
     */
    public function write(ReducedPicture $picture, string $disk, string $folder, ?string $name = null): string
    {
        $path = $folder.'/'.($name ?? Str::random(40)).'.'.$picture->extension;

        if (! Storage::disk($disk)->put($path, $picture->bytes)) {
            throw new RuntimeException('The picture could not be stored. Please try again.');
        }

        if ($picture->small !== null) {
            SmallCopy::save($path, $picture->small, $disk);
        }

        return $path;
    }
}
