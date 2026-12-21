<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Search\SearchPage;
use App\Search\SearchQuery;

/**
 * The header search. Guest-safe: each query starts from the same public
 * listing rule its detail page uses, so a result never opens a 404 and never
 * shows a row another storefront listing hides.
 *
 * A group is a BusinessType value (its rows are items), `store` or `place`
 * (the admin's own places; a store is never repeated there).
 */
interface StorefrontSearchRepositoryContract
{
    public const STORES = 'store';

    public const PLACES = 'place';

    /**
     * One page of the best matches, ranked by App\Search\SearchRanker.
     *
     * `$pincode` is the header's location. Items come only from stores that
     * sell there, as on every listing. Stores and places are never hidden by
     * it: those that reach the customer come first, the rest after them by
     * distance.
     */
    public function search(string $group, SearchQuery $query, ?string $pincode, int $perPage, int $page): SearchPage;

    /** Everything of the group that is sold to a pincode, or is in it, by name. */
    public function atPincode(string $group, string $pincode, int $perPage, int $page): SearchPage;
}
