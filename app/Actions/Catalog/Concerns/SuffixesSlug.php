<?php

declare(strict_types=1);

namespace App\Actions\Catalog\Concerns;

/** Turns a base slug into a free one by suffixing -2, -3… until $taken says no. */
trait SuffixesSlug
{
    /** @param  callable(string): bool  $taken */
    private function freeSlug(string $base, callable $taken): string
    {
        $base = $base !== '' ? $base : 'item';
        $candidate = $base;

        for ($n = 2; $taken($candidate); $n++) {
            $candidate = $base.'-'.$n;
        }

        return $candidate;
    }
}
