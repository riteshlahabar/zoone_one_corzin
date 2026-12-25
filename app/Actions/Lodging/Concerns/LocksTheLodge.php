<?php

declare(strict_types=1);

namespace App\Actions\Lodging\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * Everything that takes, frees, adds or removes a room goes through this one
 * lock, so two customers cannot get the last room at the same moment.
 */
trait LocksTheLodge
{
    /** Call inside a transaction, before any other read. */
    private function lockStore(int $sellerId): void
    {
        DB::table('sellers')->where('id', $sellerId)->lockForUpdate()->first();
    }
}
