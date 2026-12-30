<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\PumpCharger;
use App\Models\PumpFacility;
use App\Models\PumpFuel;
use App\Pump\PumpOwner;
use Illuminate\Database\Eloquent\Builder;

/** The fuel prices, EV chargers and facilities of a petrol pump. Every read is scoped to one PumpOwner. */
interface PumpDetailRepositoryContract
{
    /** What counts towards the minimum to publish a store: active fuel prices, active EV chargers and active facilities marked Available. */
    public function offeredCount(int $sellerId): int;

    /** @return Builder<PumpFuel> */
    public function fuels(PumpOwner $owner): Builder;

    /** @return Builder<PumpCharger> */
    public function chargers(PumpOwner $owner): Builder;

    /** @return Builder<PumpFacility> */
    public function facilities(PumpOwner $owner): Builder;
}
