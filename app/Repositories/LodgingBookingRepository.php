<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Enums\LodgingBookingStatus as Status;
use App\Enums\PaymentStatus;
use App\Lodging\Stay;
use App\Models\LodgingBooking;
use App\Repositories\Contracts\LodgingBookingRepositoryContract;
use App\Support\EarningsTotals;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class LodgingBookingRepository implements LodgingBookingRepositoryContract
{
    public function sellerQuery(int $sellerId): Builder
    {
        return LodgingBooking::query()->where('seller_id', $sellerId)
            ->where('status', '!=', Status::PendingPayment->value)
            ->with(['rooms.room', 'payments']);
    }

    public function customerQuery(int $customerId): Builder
    {
        return LodgingBooking::query()->where('customer_id', $customerId)
            ->with(['seller:id,store_name,phone,address_line,address_line_2,landmark,city,district,state,pincode', 'roomType', 'rooms.room', 'payments']);
    }

    public function findForSeller(int $id, int $sellerId): ?LodgingBooking
    {
        return $this->sellerQuery($sellerId)->with('roomType')->whereKey($id)->first();
    }

    public function findForCustomer(int $id, int $customerId): ?LodgingBooking
    {
        return $this->customerQuery($customerId)->whereKey($id)->first();
    }

    public function findByReferenceForCustomer(string $reference, int $customerId): ?LodgingBooking
    {
        return $this->customerQuery($customerId)->where('reference', $reference)->first();
    }

    public function filterByStatus(Builder $query, string $status): void
    {
        match ($wanted = Status::tryFrom($status)) {
            null => null,
            Status::Requested => $query->where('status', Status::Requested->value)->beforeCheckIn(),
            Status::Expired => $query->where('status', Status::Requested->value)->whereNot(fn (Builder $coming) => $coming->beforeCheckIn()),
            default => $query->where('status', $wanted->value),
        };
    }

    public function waitingCount(int $sellerId): int
    {
        $query = LodgingBooking::query()->where('seller_id', $sellerId);
        $this->filterByStatus($query, Status::Requested->value);

        return $query->count();
    }

    public function holdingOnNight(int $sellerId, CarbonImmutable $night): Collection
    {
        $day = $night->format('Y-m-d');

        return LodgingBooking::query()->where('seller_id', $sellerId)
            ->where('check_in', '<=', $day)->where('check_out', '>', $day)
            ->holding()->with('rooms')->get()->toBase();
    }

    public function firstInRoom(int $roomId, Stay $stay): ?LodgingBooking
    {
        return LodgingBooking::query()
            ->whereHas('rooms', fn (Builder $room) => $room->where('lodging_room_id', $roomId))
            ->holding()->overlapping($stay)->orderBy('check_in')->first();
    }

    public function countOnType(int $roomTypeId): int
    {
        return LodgingBooking::query()->where('lodging_room_type_id', $roomTypeId)->count();
    }

    public function mostGuestsPerRoomOnType(int $roomTypeId): int
    {
        return (int) LodgingBooking::query()->where('lodging_room_type_id', $roomTypeId)
            ->holding()->beforeCheckOut()->withCount('rooms')->get()
            ->max(fn (LodgingBooking $booking): int => (int) ceil($booking->guests / max(1, $booking->rooms_count)));
    }

    public function referenceExists(string $reference): bool
    {
        return LodgingBooking::query()->where('reference', $reference)->exists();
    }

    public function expiredStillPaid(): Collection
    {
        $query = LodgingBooking::query()->whereHas('payments', fn (Builder $paid) => $paid->where('status', PaymentStatus::Paid->value));
        $this->filterByStatus($query, Status::Expired->value);

        return $query->orderBy('id')->get()->toBase();
    }

    public function finishedNotEarned(): Collection
    {
        return LodgingBooking::query()->where('status', Status::Confirmed->value)
            ->whereNot(fn (Builder $staying) => $staying->beforeCheckOut())
            ->where('seller_payout_paise', '>', 0)
            ->whereDoesntHave('ledgerEntries')
            ->orderBy('id')->get()->toBase();
    }

    /**
     * One aggregate trip. Only a stay whose credit is on the wallet
     * (RecordLodgingEarningAction) counts, so this and the wallet cannot
     * disagree; whereHas is an EXISTS, so a stay counts once. The select list
     * is a fixed string; the bounds are bound parameters.
     */
    public function earningsTotals(int $sellerId, ?\DateTimeInterface $from = null, ?\DateTimeInterface $to = null): EarningsTotals
    {
        $row = LodgingBooking::query()->where('seller_id', $sellerId)
            ->where('status', Status::Confirmed->value)
            ->whereHas('ledgerEntries', fn (Builder $credit) => $credit
                ->where('type', LedgerEntryType::OrderEarning->value)
                ->where('direction', LedgerDirection::Credit->value))
            ->when($from !== null, fn (Builder $q) => $q->where('check_out', '>=', $from->format('Y-m-d')))
            ->when($to !== null, fn (Builder $q) => $q->where('check_out', '<=', $to->format('Y-m-d')))
            ->toBase()
            ->selectRaw(
                'count(*) as bookings_count, '
                .'coalesce(sum(total_paise), 0) as gross_paise, '
                .'coalesce(sum(commission_paise), 0) as commission_paise, '
                .'coalesce(sum(seller_payout_paise), 0) as net_paise'
            )
            ->first();

        return EarningsTotals::fromBookingAggregate($row);
    }
}
