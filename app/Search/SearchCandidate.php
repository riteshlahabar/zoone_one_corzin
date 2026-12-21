<?php

declare(strict_types=1);

namespace App\Search;

/** One row that may match. The texts are folded by SearchText. */
final readonly class SearchCandidate
{
    /**
     * @param  string  $category  its own category; every one of a store's
     * @param  string  $marketplace  the category above an item's own
     * @param  string  $other  what it sells, or who sells it
     * @param  string  $area  its address
     * @param  bool  $reaches  a store that sells to the customer, or a place close to them
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $category = '',
        public string $marketplace = '',
        public string $other = '',
        public string $area = '',
        public bool $reaches = true,
        public ?float $distanceKm = null,
    ) {}
}
