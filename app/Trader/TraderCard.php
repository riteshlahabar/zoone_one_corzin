<?php

declare(strict_types=1);

namespace App\Trader;

use App\Support\SellerRating;

/** One card of the traders list. */
final readonly class TraderCard
{
    /** @param  list<string>  $products  the first few names of what it supplies */
    public function __construct(
        public TraderProfile $trader,
        public SellerRating $rating,
        public array $products,
    ) {}
}
