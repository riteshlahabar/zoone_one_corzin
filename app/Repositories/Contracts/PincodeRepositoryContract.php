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

    /** @return list<string> distinct states in the master, A–Z */
    public function states(): array;

    public function stateExists(string $state): bool;

    public function cityExists(string $state, string $city): bool;

    /**
     * Cities (districts) whose name starts with `$term`, each with its state.
     *
     * @return list<array{city: string, state: string}>
     */
    public function suggestCities(string $term, int $limit = 8): array;
}
