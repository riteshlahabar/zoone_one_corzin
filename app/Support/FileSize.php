<?php

declare(strict_types=1);

namespace App\Support;

/** A file size limit in kilobytes, as people read it: "2 MB", "256 KB". */
final class FileSize
{
    public static function label(int $kilobytes): string
    {
        return $kilobytes < 1024 ? "{$kilobytes} KB" : round($kilobytes / 1024, 1).' MB';
    }
}
