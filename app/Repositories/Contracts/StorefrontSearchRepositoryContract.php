<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\BusinessType;
use Illuminate\Database\Eloquent\Builder;

/**
 * The header search. Guest-safe: each query starts from the same public
 * listing rule its detail page uses, so a result never opens a 404 and never
 * shows a row another storefront listing hides.
 */
interface StorefrontSearchRepositoryContract
{
    /**
     * Products, food items or services whose name, subcategory, category or
     * store name contains the term; name matches first.
     *
     * `$servesPincode` is the header's location; null does not filter.
     */
    public function itemsQuery(BusinessType $type, string $term, ?string $servesPincode = null): Builder;

    /** Stores whose name, city, pincode or category contains the term. */
    public function storesQuery(string $term, ?string $servesPincode = null): Builder;
}
