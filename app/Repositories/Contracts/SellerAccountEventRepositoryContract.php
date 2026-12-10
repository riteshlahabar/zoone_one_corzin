<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Builder;

/** Reads one seller's account history. Writes go through RecordSellerEventAction. */
interface SellerAccountEventRepositoryContract
{
    /** Every event for this seller only, with the acting user loaded. */
    public function historyQuery(int $sellerId): Builder;
}
