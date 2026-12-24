<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Booking\StoredTime;
use App\Enums\PaymentStatus;
use App\Enums\TableBookingStatus as Status;
use App\Models\TableBooking;
use App\Repositories\Contracts\TableBookingRepositoryContract;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class TableBookingRepository implements TableBookingRepositoryContract
{
    public function listQuery(): Builder
    {
        return TableBooking::query()->with(['seller:id,store_name,phone', 'customer:id,name', 'diningTable']);
    }

    /** A booking not paid yet is not the restaurant's to see, as for service bookings. */
    public function sellerQuery(int $sellerId): Builder
    {
        return TableBooking::query()->where('seller_id', $sellerId)
            ->where('status', '!=', Status::PendingPayment->value)
            ->with(['diningTable', 'dishes', 'payments']);
    }

    public function customerQuery(int $customerId): Builder
    {
        return TableBooking::query()->where('customer_id', $customerId)
            ->with(['seller:id,store_name,phone,address_line,city,state,pincode', 'diningTable', 'dishes', 'payments']);
    }

    public function find(int $id): ?TableBooking
    {
        return $this->listQuery()->whereKey($id)->first();
    }

    public function findForSeller(int $id, int $sellerId): ?TableBooking
    {
        return $this->sellerQuery($sellerId)->whereKey($id)->first();
    }

    public function findForCustomer(int $id, int $customerId): ?TableBooking
    {
        return $this->customerQuery($customerId)->whereKey($id)->first();
    }

    public function findByReferenceForCustomer(string $reference, int $customerId): ?TableBooking
    {
        return $this->customerQuery($customerId)->where('reference', $reference)->first();
    }

    public function filterByStatus(Builder $query, string $status): void
    {
        if ($status === self::OPEN) {
            $this->whereHolds($query);

            return;
        }

        match ($wanted = Status::tryFrom($status)) {
            null => null,
            Status::Requested => $query->where('status', Status::Requested->value)->where('starts_at', '>', StoredTime::now()),
            Status::Expired => $query->where('status', Status::Requested->value)->where('starts_at', '<=', StoredTime::now()),
            default => $query->where('status', $wanted->value),
        };
    }

    public function waitingCount(int $sellerId): int
    {
        $query = TableBooking::query()->where('seller_id', $sellerId);
        $this->filterByStatus($query, Status::Requested->value);

        return $query->count();
    }

    public function holding(int $sellerId, CarbonImmutable $from, CarbonImmutable $to, ?int $ignoreId = null): Collection
    {
        $query = TableBooking::query()->where('seller_id', $sellerId)
            ->where('starts_at', '<', $to)->where('ends_at', '>', $from)
            ->when($ignoreId !== null, fn (Builder $q) => $q->whereKeyNot($ignoreId));
        $this->whereHolds($query);

        return $query->get();
    }

    public function finished(int $sellerId, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return TableBooking::query()->where('seller_id', $sellerId)
            ->where('starts_at', '<', $to)->where('ends_at', '>', $from)
            ->whereIn('status', [Status::Completed->value, Status::NoShow->value])
            ->get();
    }

    public function upcomingOnTable(int $tableId): Builder
    {
        $query = TableBooking::query()->where('dining_table_id', $tableId)->where('ends_at', '>', StoredTime::now());
        $this->whereHolds($query);

        return $query;
    }

    public function upcomingStarts(int $sellerId): Collection
    {
        $query = TableBooking::query()->where('seller_id', $sellerId)->where('starts_at', '>', StoredTime::now());
        $this->whereHolds($query);

        return $query->get(['starts_at'])->map(fn (TableBooking $booking): CarbonImmutable => $booking->starts_at->toImmutable())->values();
    }

    public function referenceExists(string $reference): bool
    {
        return TableBooking::query()->where('reference', $reference)->exists();
    }

    public function expiredStillPaid(): Collection
    {
        $query = TableBooking::query()->whereHas('payments', fn (Builder $paid) => $paid->where('status', PaymentStatus::Paid->value));
        $this->filterByStatus($query, Status::Expired->value);

        return $query->orderBy('id')->get();
    }

    /** Waiting for payment, confirmed, arrived, or a request that can still be answered. The rest release their table. */
    private function whereHolds(Builder $query): void
    {
        $query->where(fn (Builder $any) => $any
            ->whereIn('status', [Status::PendingPayment->value, Status::Confirmed->value, Status::Arrived->value])
            ->orWhere(fn (Builder $waiting) => $waiting
                ->where('status', Status::Requested->value)->where('starts_at', '>', StoredTime::now())));
    }
}
