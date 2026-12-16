<?php

declare(strict_types=1);

namespace App\Support;

/**
 * A typed search term as a LIKE pattern, always passed as a binding. The
 * wildcards % and _ are escaped, so they are searched for as plain text.
 */
final class LikePattern
{
    public static function contains(string $term): string
    {
        return '%'.self::startsWith($term);
    }

    public static function startsWith(string $term): string
    {
        return addcslashes($term, '%_\\').'%';
    }
}
