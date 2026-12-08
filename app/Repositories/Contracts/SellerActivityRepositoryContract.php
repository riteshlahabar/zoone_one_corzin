<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Seller;
use Carbon\CarbonInterface;
use Illuminate\Support\LazyCollection;

/**
 * The one question the inactivity sweep asks. Its own repository rather than
 * another method on SellerRepository: that file answers "what does a screen
 * show", this one answers "which stores have gone quiet", and the two have no
 * reason to change together.
 */
interface SellerActivityRepositoryContract
{
    /**
     * Approved stores whose owner has not opened the panel since `$cutoff`.
     *
     * Lazy, and keyed off the id, because shared hosting runs this inside a
     * cron process with a small memory limit — the sweep must not load every
     * idle store at once.
     *
     * A null last_active_at is excluded on purpose: the column is stamped at
     * approval, so null means the store has never been approved and the
     * status filter has already ruled it out.
     *
     * @return LazyCollection<int, Seller>
     */
    public function idleApprovedStores(CarbonInterface $cutoff): LazyCollection;
}
