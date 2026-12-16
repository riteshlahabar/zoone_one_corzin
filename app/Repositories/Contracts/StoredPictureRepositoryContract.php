<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Pictures\ReducedPicture;
use Illuminate\Support\Collection;

/**
 * The database columns that point at stored pictures, for reducing the ones
 * already there (`pictures:reduce-stored`). Targets are a fixed list of
 * "table.column" keys; nothing a caller passes becomes a table or column.
 */
interface StoredPictureRepositoryContract
{
    /** @return list<string> every "table.column" holding a picture path */
    public function targets(): array;

    /**
     * Rows with a path, in id order and chunks; each has `id` and `path`.
     *
     * @param  callable(Collection<int, object>): void  $callback
     */
    public function eachChunk(string $target, int $size, callable $callback): void;

    /** Point every row of this target from the old path to the new file. */
    public function repoint(string $target, string $old, string $new, ReducedPicture $picture): int;

    /** Does any row of any target still use this path? */
    public function isUsed(string $path): bool;

    /** Forget the cached banners and business settings, which hold paths. */
    public function forgetCached(): void;
}
