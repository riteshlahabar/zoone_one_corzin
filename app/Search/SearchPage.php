<?php

declare(strict_types=1);

namespace App\Search;

use Illuminate\Pagination\LengthAwarePaginator;

/** One page of one result group, with what a card adds about each row. */
final readonly class SearchPage
{
    /**
     * @param  array<int, float>  $distances  row id => km from the customer's pincode, where it can be measured
     * @param  list<int>  $outOfReach  stores that do not sell to that pincode
     * @param  bool  $partial  no row matches every word
     */
    public function __construct(
        public LengthAwarePaginator $rows,
        public array $distances = [],
        public array $outOfReach = [],
        public bool $partial = false,
    ) {}
}
