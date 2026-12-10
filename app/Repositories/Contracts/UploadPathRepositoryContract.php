<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use Illuminate\Support\Collection;

/**
 * Reads and rewrites the image path columns of public uploads, for the
 * one-time move into public/uploads (`uploads:migrate-public`).
 *
 * Targets are a fixed list of "table.column" keys; nothing a caller passes
 * ever becomes a table or column name.
 */
interface UploadPathRepositoryContract
{
    public const TARGETS = [
        'items.image_path',
        'item_images.path',
        'sellers.logo_path',
        'sellers.cover_path',
        'categories.image_path',
        'super_categories.image_path',
        'home_banners.image_path',
        'coupons.image_path',
    ];

    /**
     * Rows with a non-empty path, in id order and chunks. Each row has
     * `id`, `path`, `owner_id` (store id, or null) and `item_kind` (or null).
     *
     * @param  callable(Collection<int, object>): void  $callback
     */
    public function eachChunk(string $target, int $size, callable $callback): void;

    public function updatePath(string $target, int $id, string $path): void;
}
