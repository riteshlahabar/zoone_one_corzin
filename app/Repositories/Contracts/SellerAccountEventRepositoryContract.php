<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\SellerAccountEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Reads one seller's account history. Writes go through RecordSellerEventAction. */
interface SellerAccountEventRepositoryContract
{
    /** Every event for this seller only, with the acting user loaded. */
    public function historyQuery(int $sellerId): Builder;

    /** Every event of one seller account, across its stores. */
    public function accountHistoryQuery(int $accountId): Builder;

    /**
     * What happened to the account's KYC papers after they were first sent,
     * oldest first: verified, unverified, rejected, edited, deleted.
     *
     * @return Collection<int, SellerAccountEvent>
     */
    public function kycPaperEvents(int $accountId): Collection;
}
