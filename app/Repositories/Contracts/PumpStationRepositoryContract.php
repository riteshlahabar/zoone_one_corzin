<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Place;
use App\Pump\PumpListFilters;
use App\Pump\PumpOffer;
use App\Pump\PumpSpot;
use App\Serviceability\AroundPincode;
use Illuminate\Support\Collection;

/** Petrol pumps for customers: the approved stores of that type and the admin's active places of that type. */
interface PumpStationRepositoryContract
{
    /**
     * Every pump that matches, unordered; those near the customer when
     * `$around` is given, each with its distance. Areas are left to the caller.
     *
     * @return Collection<int, PumpSpot>
     */
    public function spots(PumpListFilters $filters, ?AroundPincode $around = null): Collection;

    /**
     * The admin's active places of the given ids, with what a card shows.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Place> by id
     */
    public function places(array $ids): Collection;

    /**
     * What each pump offers. One without anything has an empty offer.
     *
     * @param  bool  $stores  whether the ids are of stores, or of the admin's places
     * @param  list<int>  $ids
     * @return array<int, PumpOffer> by id
     */
    public function offers(bool $stores, array $ids): array;
}
