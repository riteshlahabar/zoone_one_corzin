<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Repositories\Contracts\UploadPathRepositoryContract;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class UploadPathRepository implements UploadPathRepositoryContract
{
    public function eachChunk(string $target, int $size, callable $callback): void
    {
        [$table, $column] = $this->split($target);

        $this->query($table, $column)->chunkById($size, $callback, "{$table}.id", 'id');
    }

    public function updatePath(string $target, int $id, string $path): void
    {
        [$table, $column] = $this->split($target);

        DB::table($table)->where('id', $id)->update([$column => $path]);
    }

    /** @return array{0: string, 1: string} */
    private function split(string $target): array
    {
        if (! in_array($target, self::TARGETS, true)) {
            throw new InvalidArgumentException("Unknown upload target [{$target}].");
        }

        return explode('.', $target, 2);
    }

    private function query(string $table, string $column): Builder
    {
        $path = "{$table}.{$column}";

        $query = match ($table) {
            'items' => DB::table('items')->select(['items.id', "{$path} as path", 'items.seller_id as owner_id', 'items.kind as item_kind']),
            'item_images' => DB::table('item_images')
                ->join('items', 'items.id', '=', 'item_images.item_id')
                ->select(['item_images.id', "{$path} as path", 'items.seller_id as owner_id', 'items.kind as item_kind']),
            'sellers' => DB::table('sellers')->select(['sellers.id', "{$path} as path", 'sellers.id as owner_id']),
            'coupons' => DB::table('coupons')->select(['coupons.id', "{$path} as path", 'coupons.seller_id as owner_id']),
            default => DB::table($table)->select(["{$table}.id", "{$path} as path"]),
        };

        return $query->whereNotNull($path)->where($path, '!=', '');
    }
}
