<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\PumpDetail;
use App\Pump\PumpOwner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** The fuel prices, EV chargers, facilities and photos of a petrol pump. Every read is scoped to one PumpOwner. */
interface PumpDetailRepositoryContract
{
    /** What counts towards the minimum to publish a store: active fuel prices, active EV chargers and active facilities marked Available. */
    public function offeredCount(int $sellerId): int;

    /** Photos belong to a store only: a place has its own. */
    public function rows(PumpDetail $what, PumpOwner $owner): Builder;

    /** Null when it is another pump's. */
    public function find(PumpDetail $what, PumpOwner $owner, int $id): ?Model;
}
