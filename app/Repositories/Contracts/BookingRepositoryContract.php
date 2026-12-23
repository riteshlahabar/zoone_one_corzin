<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Booking;
use App\Support\EarningsTotals;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Booking reads. Every per-booking lookup is scoped to its owner — the
 * customer who placed it or the store it was placed with — so an id from a
 * URL or a form can only ever resolve inside that party's own bookings.
 */
interface BookingRepositoryContract
{
    public function findForCustomer(int $bookingId, int $customerId): ?Booking;

    /** The online payment's lookup: by booking number, only the customer's own. */
    public function findByReferenceForCustomer(string $reference, int $customerId): ?Booking;

    public function findForSeller(int $bookingId, int $sellerId): ?Booking;

    /**
     * The "My Bookings" list.
     *
     * @param  string  $tab  all | upcoming | completed | cancelled
     * @param  string  $sort  newest | oldest
     */
    public function customerQuery(int $customerId, string $tab = 'all', string $sort = 'newest'): Builder;

    /** @return array{all: int, upcoming: int, completed: int, cancelled: int} */
    public function customerCounts(int $customerId): array;

    /**
     * The provider's queue.
     *
     * @param  string  $tab  incoming | upcoming | active | completed | closed | all
     */
    public function sellerQuery(int $sellerId, string $tab = 'incoming'): Builder;

    /** @return array<string, int> keyed by tab */
    public function sellerCounts(int $sellerId): array;

    /**
     * This store's latest bookings, newest first, with what a list row shows —
     * the seller dashboard's recent-bookings card.
     *
     * @return Collection<int, Booking>
     */
    public function recentForSeller(int $sellerId, int $limit = 5): Collection;

    /**
     * Appointments of this store that start inside one window (IST wall clock,
     * like starts_at), leaving out declined, cancelled and unpaid ones.
     */
    public function appointmentCountForSeller(int $sellerId, \DateTimeInterface $from, \DateTimeInterface $to): int;

    /**
     * What one store's completed bookings earned, by completed_at (IST
     * wall-clock, like delivered_at). Read from the snapshot columns written
     * on completion, never recomputed.
     */
    public function earningsTotals(int $sellerId, ?\DateTimeInterface $from = null, ?\DateTimeInterface $to = null): EarningsTotals;

    /**
     * Completed bookings of the window, paid online, no settlement has claimed, oldest first
     * (requirement 9.3) — the bookings half of OrderRepository::unsettledDeliveredQuery().
     */
    public function unsettledCompletedQuery(int $sellerId, \DateTimeInterface $from, \DateTimeInterface $to): Builder;

    /**
     * Every booking for the admin's list and report. shown_commission_paise and
     * shown_payout_paise are empty on one that is cancelled, declined or not yet
     * paid for online (point 79).
     */
    public function reportQuery(): Builder;

    /**
     * Slot-holding bookings for one provider that overlap [from, to), as
     * starts_at/ends_at pairs — the calendar counts them against capacity.
     */
    public function slotLoad(int $sellerId, CarbonImmutable $from, CarbonImmutable $to, ?int $ignoreBookingId = null): Collection;

    /**
     * The same bookings with reference, status and customer name, earliest
     * first, for the provider's own slot list.
     *
     * @return Collection<int, Booking>
     */
    public function liveBetween(int $sellerId, CarbonImmutable $from, CarbonImmutable $to): Collection;

    /**
     * Start times from today on that live bookings hold or wait for: the booked
     * time, a requested new time and a proposed one.
     *
     * @return Collection<int, CarbonImmutable>
     */
    public function liveStarts(int $sellerId): Collection;

    public function referenceExists(string $reference): bool;

    /** Confirmed, started and completed bookings: those whose price is agreed. For BookingMoneyAudit. */
    public function agreedQuery(): Builder;

    /** Reschedule requests the provider approved on this booking, counted from booking_events. */
    public function approvedRescheduleCount(int $bookingId): int;
}
