<?php

declare(strict_types=1);

namespace App\Trader;

use App\Enums\SupplierType;
use App\Enums\TraderOrderBand;
use App\Enums\TraderSort;

/** What the traders list is narrowed to. The page checks every value first. */
final readonly class TraderFilters
{
    /**
     * @param  ?int  $categoryId  a subcategory the trader deals in
     * @param  list<list<string>>  $markets  market names; one of every group must be the trader's
     * @param  list<SupplierType>  $types
     */
    public function __construct(
        public string $search = '',
        public ?int $categoryId = null,
        public array $markets = [],
        public array $types = [],
        public bool $verifiedOnly = false,
        public ?TraderOrderBand $orderBand = null,
        public TraderSort $sort = TraderSort::Recommended,
    ) {}
}
