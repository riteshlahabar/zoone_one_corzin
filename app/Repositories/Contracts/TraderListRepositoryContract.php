<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Serviceability\AroundPincode;
use App\Trader\TraderFilters;
use App\Trader\TraderOwner;
use App\Trader\TraderProfile;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;

/**
 * The traders customers may see: the approved Market Yard stores and the
 * admin's active places of that type, as one list.
 */
interface TraderListRepositoryContract
{
    /**
     * Every trader the filters let through, unordered, as rows of id, name,
     * is_store, rating and reviews.
     */
    public function rows(TraderFilters $filters): QueryBuilder;

    /**
     * The same rows near a customer, each with its `distance_km` (null when it
     * cannot be measured). At most NearbyPage::CAP + 1 of the stores and of
     * the places, the nearest.
     *
     * @return Collection<int, object>
     */
    public function around(AroundPincode $around, TraderFilters $filters): Collection;

    /**
     * The traders of these rows, in their order.
     *
     * @param  Collection<int, object>  $rows  each with id and is_store
     * @return Collection<int, TraderProfile>
     */
    public function profiles(Collection $rows): Collection;

    /** One trader with its photos and opening hours; null when customers may not see it. */
    public function find(TraderOwner $owner): ?TraderProfile;

    /**
     * The names of what these traders supply now, each name once, A to Z.
     *
     * @param  Collection<int, TraderProfile>  $traders
     * @return array<string, list<string>> by TraderProfile::key()
     */
    public function productNames(Collection $traders): array;

    /**
     * The market names of the traders of these rows, or of every listed one.
     *
     * @param  ?Collection<int, object>  $rows  each with id and is_store
     * @return list<string>
     */
    public function markets(?Collection $rows): array;
}
