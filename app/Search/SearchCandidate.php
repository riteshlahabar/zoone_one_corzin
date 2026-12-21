<?php

declare(strict_types=1);

namespace App\Search;

/** One row that may match. The texts are folded by SearchText. */
final readonly class SearchCandidate
{
    /**
     * @param  string  $other  what it sells, or who sells it
     * @param  string  $area  its address
     * @param  bool  $reaches  a store that sells to the customer, or a place close to them
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $category = '',
        public string $other = '',
        public string $area = '',
        public bool $reaches = true,
        public ?float $distanceKm = null,
    ) {}
}
