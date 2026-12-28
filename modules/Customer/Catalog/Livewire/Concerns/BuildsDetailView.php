<?php

declare(strict_types=1);

namespace Modules\Customer\Catalog\Livewire\Concerns;

use App\Models\Item;
use App\Support\ItemPhotoUrl;
use App\Support\Money;

/**
 * The read-only pieces of the product page that are not the buy flow: the
 * photo gallery and the compare-at price. Each is derived from real columns;
 * nothing is shown when a column is empty.
 */
trait BuildsDetailView
{
    /**
     * The cover image, then the gallery rows, in position order — led by all
     * of the chosen variation's own photos, its cover first. A stored
     * value reaches an <img src> only through ItemPhotoUrl: an http(s) URL or
     * one of our own uploads on the public disk, so it can never become a
     * javascript: or data: URI or point outside that folder. Empty when there is no photo
     * at all — the view then draws the neutral placeholder.
     *
     * @return array<string, string> stored value => its address, for the full photo
     */
    private function photos(Item $item, ?Item $variation = null): array
    {
        return collect([$variation, $item])
            ->filter()
            ->flatMap(fn (Item $row): array => [$row->image_path, ...$row->images->pluck('path')->all()])
            ->mapWithKeys(fn ($path): array => is_string($path) ? [$path => ItemPhotoUrl::for($path)] : [])
            ->filter()
            ->all();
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
}
