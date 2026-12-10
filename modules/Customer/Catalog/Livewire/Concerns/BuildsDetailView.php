<?php

declare(strict_types=1);

namespace Modules\Customer\Catalog\Livewire\Concerns;

use App\Models\Item;
use App\Repositories\Contracts\ItemRepositoryContract;
use App\Support\Money;
use Illuminate\Support\Collection;

/**
 * The read-only pieces of the product page that are not the buy flow: the
 * photo gallery, the compare-at price, and the "more from this store" strip.
 * Each is derived from real columns; nothing is shown when a column is empty.
 */
trait BuildsDetailView
{
    /** How many other items of the same store the page offers. */
    private const STORE_STRIP = 4;

    /**
     * The cover image, then the gallery rows, in position order. A stored
     * path reaches an <img src> only when it is an http(s) URL, so a value can
     * never become a javascript: or data: URI. Empty when there is no photo
     * at all — the view then draws the neutral placeholder.
     *
     * @return list<string>
     */
    private function photos(Item $item): array
    {
        $paths = collect([$item->image_path])
            ->merge($item->images->pluck('path'))
            ->filter(fn ($path): bool => is_string($path) && preg_match('#^https?://#i', $path) === 1)
            ->unique()
            ->values();

        return $paths->all();
    }

    /**
     * The struck-through "was" price and the whole-percent saving, only when
     * the selected option carries a compare-at price above what it sells for.
     *
     * @return array{was: Money, percentOff: int}|null
     */
    private function compareAt(Item $option): ?array
    {
        $was = (int) $option->compare_at_price_paise;
        $now = (int) $option->price_paise;

        if ($was <= $now || $now <= 0) {
            return null;
        }

        return [
            'was' => Money::fromPaise($was),
            // Integer maths on paise: never a float near money.
            'percentOff' => intdiv(($was - $now) * 100, $was),
        ];
    }

    /**
     * Other items the same store has on sale now, on the same public filter
     * as the store's own shelf, so no card here can 404.
     *
     * @return Collection<int, Item>
     */
    private function moreFromStore(Item $item): Collection
    {
        return app(ItemRepositoryContract::class)
            ->publicShelfForSeller((int) $item->seller_id)
            ->limit(self::STORE_STRIP + 1)
            ->get()
            ->reject(fn (Item $other): bool => (int) $other->id === (int) $item->id)
            ->take(self::STORE_STRIP)
            ->values();
    }
}
