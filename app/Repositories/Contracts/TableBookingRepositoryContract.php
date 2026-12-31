<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\TableBooking;
use App\Support\EarningsTotals;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Table bookings, always scoped to the customer, the store or (for admin) none. */
interface TableBookingRepositoryContract
{
    /** The pseudo status of filterByStatus() for what is not over yet. */
    public const OPEN = 'open';

    /** Every booking, with what a list shows. For the admin panel. */
    public function listQuery(): Builder;

    public function sellerQuery(int $sellerId): Builder;

    public function customerQuery(int $customerId): Builder;

    public function find(int $id): ?TableBooking;

    public function findForSeller(int $id, int $sellerId): ?TableBooking;

    public function findForCustomer(int $id, int $customerId): ?TableBooking;

    /** The online payment's lookup: by booking number, only the customer's own. */
    public function findByReferenceForCustomer(string $reference, int $customerId): ?TableBooking;

    /** Narrows to a TableBookingStatus as people read it, or to OPEN. Anything else is ignored. */
    public function filterByStatus(Builder $query, string $status): void;

    /** Requests the restaurant still has to answer. */
    public function waitingCount(int $sellerId): int;

    /**
     * Bookings that hold a table at some moment between the two.
     *
     * @return Collection<int, TableBooking>
     */
    public function holding(int $sellerId, CarbonImmutable $from, CarbonImmutable $to, ?int $ignoreId = null): Collection;

    /**
     * Bookings between the two whose visit is over, or nobody came. They held their table until then.
     *
     * @return Collection<int, TableBooking>
     */
    public function finished(int $sellerId, CarbonImmutable $from, CarbonImmutable $to): Collection;

    /** Bookings that hold this table from now on. */
    public function upcomingOnTable(int $tableId): Builder;

    /** @return Collection<int, CarbonImmutable> the starts of a store's bookings still to come that hold a table */
    public function upcomingStarts(int $sellerId): Collection;

    public function referenceExists(string $reference): bool;

    /** @return Collection<int, TableBooking> requests whose time came unanswered while their online payment is still held */
    public function expiredStillPaid(): Collection;

    /**
     * What one restaurant's table bookings earned, as its wallet was credited
     * for them: completed or no-show, paid online. Dated by the day of that
     * wallet credit (IST); a null bound is open. Money only, no count.
     */
    public function earningsTotals(int $sellerId, ?\DateTimeInterface $from = null, ?\DateTimeInterface $to = null): EarningsTotals;
}
