<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

/**
 * Laravel names a field nobody named after its key: "The form.price rupees
 * field". This names it in words, "The price (₹) field", on every form, so a
 * screen only names a field itself when it wants other words.
 */
final class WordedValidator extends Validator
{
    public function getDisplayableAttribute($attribute): string
    {
        $name = (string) parent::getDisplayableAttribute($attribute);

        if ($name !== str_replace('_', ' ', Str::snake($attribute))) {
            return $name;
        }

        // newVariants.0.price_rupees → price_rupees
        $parts = array_filter(explode('.', $attribute), fn (string $part): bool => ! is_numeric($part) && $part !== '*');

        return $parts === [] ? $name : FieldLabel::midSentence(FieldLabel::for(Str::snake((string) end($parts))));
    }
}
