<?php

declare(strict_types=1);

namespace App\Rules;

use App\Exceptions\PictureRefusedException;
use App\Pictures\MemoryBudget;
use App\Pictures\PictureInspector;
use App\Pictures\PicturePurpose;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Tells the person while they are still on the form that a picture cannot be
 * processed (too many pixels, or a server without the format). Header only;
 * PictureStore checks again on save. Other files are left to `mimes`.
 */
final class ProcessablePicture implements ValidationRule
{
    public function __construct(private readonly PicturePurpose $purpose) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! str_starts_with((string) $value->getMimeType(), 'image/')) {
            return;
        }

        try {
            app(MemoryBudget::class)->raisedFor(
                fn () => app(PictureInspector::class)->inspect((string) $value->getRealPath(), $this->purpose),
            );
        } catch (PictureRefusedException $e) {
            $fail($e->getMessage());
        }
    }
}
