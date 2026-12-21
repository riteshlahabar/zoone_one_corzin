<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Item;
use Illuminate\Database\Eloquent\Collection;

/** The home page's "Popular products" strip. Fully automatic: nobody picks what it shows. */
interface PopularItemRepositoryContract
{
    /** Sales and views count over this many IST days, today included. */
    public const WINDOW_DAYS = 30;

    /**
     * Publicly listed products, each once: the most units sold in the window
     * first, then the most viewed, then the newest until the strip is full.
     *
     * Visibility, stock and the pincode are the same as
     * ItemRepositoryContract::latestPubliclyListed() and are read fresh, so it
     * is never shorter than that list. Null does not filter by pincode.
     *
     * @return Collection<int, Item>
     */
    public function popularPubliclyListed(int $limit, ?string $servesPincode = null): Collection;
}
