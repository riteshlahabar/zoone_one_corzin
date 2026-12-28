<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\PincodeCentroid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Reads of the pincode centroid table.
 *
 * Deliberately tiny: every screen needs one of two things — resolve the
 * customer's pincode to a point, or offer a few suggestions while they type.
 */
interface PincodeRepositoryContract
{
    /**
     * The row for one pincode, or null when it is not in the dataset. It may
     * have no location: use `located()` to measure from it.
     *
     * Callers must handle null rather than assume: an imported dataset is
     * never complete, and a pincode that is valid by the regex can still be
     * absent. A null means "cannot measure", not "not serviceable".
     */
    public function centroid(string $pincode): ?PincodeCentroid;

    /** The row only when it has a map location to measure from, else null. */
    public function located(string $pincode): ?PincodeCentroid;

    /**
     * Those of the pincodes that have a map location, in one query.
     *
     * @param  list<string>  $pincodes
     * @return array<string, PincodeCentroid> pincode => its row
     */
    public function locatedAmong(array $pincodes): array;

    /**
     * Suggestions for the picker — matches a partial pincode or a city name.
     *
     * @return Collection<int, PincodeCentroid>
     */
    public function suggest(string $term, int $limit = 8): Collection;

    /**
     * The pincode whose centroid is closest to a point, searched within
     * about 25 km; null when none is that close (outside the dataset).
     */
    public function nearest(float $lat, float $lng): ?PincodeCentroid;

    public function count(): int;

    /** Every pincode with `sellers_count` (approved stores covering it), for the admin list. */
    public function listQuery(): Builder;

    /** Narrow listQuery() to pincodes with, or without, a map location. */
    public function onlyLocated(Builder $query, bool $located): void;

    /** Narrow listQuery() to pincodes at least one approved store covers. */
    public function onlyWithSellers(Builder $query): void;

    /** @return list<string> states that have at least one pincode in the master, A–Z; the full list is IndianStates */
    public function states(): array;

    public function cityExists(string $state, string $city): bool;

    /**
     * The cities (districts) of the given states, A–Z: the Delivery Areas city list.
     *
     * @param  list<string>  $states
     * @return array<string, list<string>> state => its cities
     */
    public function citiesOfStates(array $states): array;

    /**
     * The pincodes of the given cities, each city matched within its state:
     * the Delivery Areas pincode list.
     *
     * @param  list<array{state: string, city: string}>  $cities
     * @return list<array{state: string, city: string, pincode: string}>
     */
    public function pincodesOfCities(array $cities): array;

    /**
     * Where the list places each of these pincodes; one missing from the list is left out.
     *
     * @param  list<string>  $pincodes
     * @return array<string, array{state: string, city: string}> pincode => its place
     */
    public function placesOf(array $pincodes): array;
}
