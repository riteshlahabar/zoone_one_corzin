<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Review;
use App\Models\Seller;
use App\Repositories\Contracts\ServingStoreRepositoryContract;
use App\Repositories\Contracts\TopRatedStoreRepositoryContract;
use App\Support\Pincode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The home page's "Top-rated stores" strip. Only published reviews count, so
 * a 1–3★ review waiting for an admin neither lifts nor sinks a store, and
 * trading() keeps out any store that may not sell (incl. an expired plan).
 */
final class TopRatedStoreRepository implements TopRatedStoreRepositoryContract
{
    public function __construct(private readonly ServingStoreRepositoryContract $servingStores) {}

    public function topRated(int $limit, float $minAverage, int $minReviews, ?string $servesPincode = null): Collection
    {
        $published = fn (string $aggregate) => Review::query()
            ->published()
            ->selectRaw($aggregate)
            ->whereColumn('reviews.seller_id', 'sellers.id');

        return Seller::query()
            ->trading()
            ->select(SellerRepository::PUBLIC_COLUMNS)
            ->addSelect([
                'reviews_avg' => $published('avg(rating)'),
                'reviews_total' => $published('count(*)'),
            ])
            ->with(['category:id,name,parent_id,business_type', ...SellerRepository::HOURS])
            ->where($published('count(*)'), '>=', max(1, $minReviews))
            // Compared in whole tenths of a star: a float binding reaches SQLite as
            // text, and text always outranks a number there.
            ->where($published('avg(rating) * 10'), '>=', (int) round($minAverage * 10))
            ->when(
                Pincode::isValid((string) $servesPincode),
                fn (Builder $q) => $q->whereIn('id', $this->servingStores->idsServingPincode((string) $servesPincode))
            )
            ->orderByDesc('reviews_avg')
            ->orderByDesc('reviews_total')
            ->orderBy('id')
            ->limit(max(1, $limit))
            ->get();
    }
}
