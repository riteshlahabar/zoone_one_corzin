<?php

declare(strict_types=1);

namespace App\Rules;

use App\Pictures\DocumentStore;
use App\Pictures\PictureStore;
use App\Support\FileSize;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/** A KYC or FSSAI file: a PDF has its own limit, a photo the one for pictures. */
final class DocumentSize implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            return;
        }

        $pdf = $value->guessExtension() === 'pdf';
        $limit = $pdf ? DocumentStore::PDF_MAX_KILOBYTES : PictureStore::MAX_KILOBYTES;

        if ($value->getSize() > $limit * 1024) {
            $fail(($pdf ? 'A PDF' : 'A photo').' must be '.FileSize::label($limit).' or smaller.');
        }
    }
}
