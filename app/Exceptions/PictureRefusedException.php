<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Pictures\PictureStore;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * An uploaded picture that cannot be accepted. The message is written for the
 * person who chose it and is safe to show. `upload` is the file refused, so a
 * screen with several file fields can show the message under the right one.
 */
final class PictureRefusedException extends RuntimeException
{
    public ?UploadedFile $upload = null;

    public function about(UploadedFile $file): self
    {
        $this->upload = $file;

        return $this;
    }

    public static function notAPicture(bool $webp = true): self
    {
        return new self($webp
            ? 'Upload a JPG, PNG or WebP picture.'
            : 'Upload a JPG or PNG picture.');
    }

    public static function unreadable(): self
    {
        return new self('This picture is damaged or incomplete and cannot be opened. Choose another one.');
    }

    public static function tooLargeFile(): self
    {
        return new self('The picture must be '.(PictureStore::MAX_KILOBYTES / 1024).' MB or smaller.');
    }

    public static function tooManyPixels(int $width, int $height): self
    {
        return new self("This picture is {$width} × {$height} px, which is too large to process. Choose a smaller size in your camera settings, or send a smaller copy.");
    }

    public static function serverCannot(string $format): self
    {
        return new self("This server cannot process {$format} pictures at the moment. Please contact support.");
    }
}
