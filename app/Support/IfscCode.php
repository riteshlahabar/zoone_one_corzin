<?php

declare(strict_types=1);

namespace App\Support;

/** An IFSC as typed or pasted, in the form that is checked and saved: no spaces, in capitals. */
final class IfscCode
{
    /** Removes spaces and the invisible characters a paste brings along; anything else stays to be refused. */
    public static function clean(mixed $typed): string
    {
        return is_scalar($typed) ? strtoupper((string) preg_replace('/[\s\p{Z}\p{Cf}]+/u', '', (string) $typed)) : '';
    }
}
