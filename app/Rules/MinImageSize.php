<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Refuses a picture too small for where it is shown, naming the size needed
 * and the size chosen. Reads the pixels from the file itself. A file that is
 * not an image is left to the `image` rule.
 */
final class MinImageSize implements ValidationRule
{
    public function __construct(
        private readonly int $width,
        private readonly int $height,
        private readonly string $label,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $size = $value instanceof UploadedFile ? $value->dimensions() : false;

        if (! is_array($size) || ($size[0] >= $this->width && $size[1] >= $this->height)) {
            return;
        }

        $fail("{$this->label} must be at least {$this->width} × {$this->height} px, or it will look blurred. This picture is {$size[0]} × {$size[1]} px.");
    }
}
