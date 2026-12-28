<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Seller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Stores on their way to being published: waiting for ZooneOne, or to be asked to publish. */
interface StorePublishRepositoryContract
{
    /** The store with its row locked until the transaction ends; null when it is gone. */
    public function lock(int $storeId): ?Seller;

    public function waitingCount(): int;

    /**
     * Those of $stores whose plan started and whose seller was not asked yet to
     * publish. Not one that is published, waiting or refused, that ZooneOne
     * suspended, or that needs no plan.
     *
     * @param  Builder<Seller>  $stores
     * @return Collection<int, Seller>
     */
    public function toInvite(Builder $stores): Collection;
}
