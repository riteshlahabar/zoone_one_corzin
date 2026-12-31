<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Lodging\Stay;
use App\Models\LodgingBooking;
use App\Support\EarningsTotals;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Lodging bookings, always scoped to the customer or the store, but for the scheduled jobs. */
interface LodgingBookingRepositoryContract
{
    /** With its rooms and payments. A booking not paid yet is not the lodge's to see, so it is left out. */
    public function sellerQuery(int $sellerId): Builder;

    /** With its rooms, payments, room type (photos) and store (name, phone, address). */
    public function customerQuery(int $customerId): Builder;

    /** As sellerQuery(), with its room type (photos). */
    public function findForSeller(int $id, int $sellerId): ?LodgingBooking;

    public function findForCustomer(int $id, int $customerId): ?LodgingBooking;

    /** The online payment's lookup: by booking number, only the customer's own. */
    public function findByReferenceForCustomer(string $reference, int $customerId): ?LodgingBooking;

    /** Narrows to a LodgingBookingStatus value as people read it. Anything else is ignored. */
    public function filterByStatus(Builder $query, string $status): void;

    /** Requests the lodge still has to answer. */
    public function waitingCount(int $sellerId): int;

    /** @return Collection<int, LodgingBooking> the ones that hold rooms on this night, with those rooms; not paid yet too */
    public function holdingOnNight(int $sellerId, CarbonImmutable $night): Collection;

    /** The first one that holds this room on a night of the stay. */
    public function firstInRoom(int $roomId, Stay $stay): ?LodgingBooking;

    /** Every booking a room type ever had, whatever became of it. */
    public function countOnType(int $roomTypeId): int;

    /** The most guests in one room of this type that current and coming bookings count on; 0 without any. */
    public function mostGuestsPerRoomOnType(int $roomTypeId): int;

    public function referenceExists(string $reference): bool;

    /** @return Collection<int, LodgingBooking> requests that expired unanswered while their online payment is still held */
    public function expiredStillPaid(): Collection;

    /** @return Collection<int, LodgingBooking> accepted stays that are over and not yet on the lodge's wallet */
    public function finishedNotEarned(): Collection;

    /**
     * What one lodge's stays earned, as its wallet was credited for them: an
     * accepted stay that is over and was paid online. Dated by the check-out
     * day (IST); a null bound is open. Each stay is counted once, as a booking.
     */
    public function earningsTotals(int $sellerId, ?\DateTimeInterface $from = null, ?\DateTimeInterface $to = null): EarningsTotals;
}
