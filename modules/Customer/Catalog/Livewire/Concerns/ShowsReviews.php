<?php

declare(strict_types=1);

namespace Modules\Customer\Catalog\Livewire\Concerns;

use App\Models\Item;
use App\Repositories\Contracts\ReviewRepositoryContract;

/**
 * The Reviews tab of a product or service page: its own published reviews, five
 * at a time, plus its average and the store's overall average.
 * Pending (1–3★ awaiting an admin) and hidden reviews never appear here.
 */
trait ShowsReviews
{
    public const REVIEWS_PAGE = 5;

    /** Hard stop, so "Show more" can never ask for an unbounded list. */
    public const REVIEWS_MAX = 100;

    public int $reviewsShown = self::REVIEWS_PAGE;

    public function showMoreReviews(): void
    {
        $this->reviewsShown = min(self::REVIEWS_MAX, $this->reviewsShown + self::REVIEWS_PAGE);
    }

    /** @return array<string, mixed> */
    private function reviewData(Item $item): array
    {
        $repo = app(ReviewRepositoryContract::class);
        $shown = max(self::REVIEWS_PAGE, min(self::REVIEWS_MAX, $this->reviewsShown));

        return [
            'itemRating' => $repo->ratingForItem((int) $item->id),
            'storeRating' => $repo->ratingForSeller((int) $item->seller_id),
            'reviewsMax' => self::REVIEWS_MAX,
            'reviews' => $repo->publishedForItem((int) $item->id)->limit($shown)->get(),
        ];
    }
}
