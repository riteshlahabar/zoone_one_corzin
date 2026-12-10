<?php

declare(strict_types=1);

namespace Modules\Customer\Catalog\Livewire\Concerns;

use App\Models\Item;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Turns one listed item into the flat card the grid renders, so the Blade
 * partial prints strings and never reaches into a model.
 *
 * Two things live here rather than in the view. Money is formatted once,
 * through App\Support\Money, because a rupee figure must never be assembled in
 * Blade. And `items.image_path` is seller-supplied free text with no upload
 * pipeline behind it, so it is only used when it is an https URL or a
 * site-relative path — otherwise the card falls back to the design page's own
 * Unsplash placeholder, which stays a placeholder: no media table, no asset
 * pipeline, exactly as the design package intends.
 */
trait BuildsListingCards
{
    /** The design page's first product photo, reused when a row has no image. */
    private const PLACEHOLDER = 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=700';

    /**
     * @return array{
     *     id: int, name: string, store: string, category: string,
     *     unit: string, price: string, food: string, photo: string, url: ?string
     * }
     */
    private function listingCard(Item $item): array
    {
        return [
            'id' => (int) $item->id,
            'name' => (string) $item->name,
            'store' => (string) ($item->seller?->store_name ?? ''),
            'category' => (string) ($item->category?->name ?? ''),
            'unit' => (string) $item->unit_label,
            'price' => $item->listingPriceLabel(),
            'food' => $item->foodType()->value,
            'photo' => self::photo($item->image_path),
            'url' => Route::has('customer.item')
                ? route('customer.item', ['id' => (int) $item->id])
                : null,
        ];
    }

    /**
     * A seller string only becomes an image source when it is plainly one.
     * Anything else — a bare filename, a `javascript:` URI — is replaced.
     */
    private static function photo(?string $path): string
    {
        $path = trim((string) $path);

        return Str::startsWith($path, ['https://', '/']) ? $path : self::PLACEHOLDER;
    }
}
