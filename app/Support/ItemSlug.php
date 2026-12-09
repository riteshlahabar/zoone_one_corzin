<?php

declare(strict_types=1);

namespace App\Support;

use App\Repositories\Contracts\ItemRepositoryContract;
use Illuminate\Support\Str;

/**
 * A free slug inside one store's catalog: the text's slug, numbered (-2, -3 …)
 * when the store already uses it. Scoped to the store, because two shops may
 * both sell a "masala-dosa". The seller never types a slug.
 */
final class ItemSlug
{
    public function __construct(private readonly ItemRepositoryContract $items) {}

    public function free(string $text, int $sellerId): string
    {
        $base = Str::slug($text) ?: 'item';

        $slug = $base;
        for ($n = 2; $this->items->slugExists($slug, $sellerId); $n++) {
            $slug = $base.'-'.$n;
        }

        return $slug;
    }
}
