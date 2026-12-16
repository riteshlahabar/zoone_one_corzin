<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\BookingEventKind;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingEvent;
use App\Repositories\Contracts\BookingRepositoryContract;
use App\Support\EarningsTotals;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class BookingRepository implements BookingRepositoryContract
{
    private const WITH = ['seller', 'service.category', 'package', 'events'];

    public function earningsTotals(int $sellerId, ?\DateTimeInterface $from = null, ?\DateTimeInterface $to = null): EarningsTotals
    {
        $row = Booking::query()
            ->where('seller_id', $sellerId)
            ->earned($from, $to)
            // toBase(): on a Booking model "commission_paise" reads the commission
            // column (StoresRupees), not this aggregate, and would answer zero.
            ->toBase()
            ->selectRaw(
                'count(*) as bookings_count, '
                .'round(coalesce(sum(price - discount), 0) * 100) as gross_paise, '
                .'round(coalesce(sum(commission), 0) * 100) as commission_paise, '
                .'round(coalesce(sum(visit_fee), 0) * 100) as delivery_paise, '
                .'round(coalesce(sum(seller_payout), 0) * 100) as net_paise'
            )
            ->first();

        return EarningsTotals::fromBookingAggregate($row);
    }

    public function reportQuery(): Builder
    {
        // Nothing is earned on these, nor expected before an online payment arrives.
        $nothing = array_column([...BookingStatus::stopped(), BookingStatus::PendingPayment], 'value');

        return Booking::query()->select('bookings.*')
            // The snapshot stays on the row; only what the report shows is emptied.
            ->selectRaw('CASE WHEN bookings.status IN (?, ?, ?) THEN NULL ELSE bookings.commission END as shown_commission', $nothing)
            ->selectRaw('CASE WHEN bookings.status IN (?, ?, ?) THEN NULL ELSE bookings.seller_payout END as shown_payout', $nothing)
            ->with('seller:id,seller_account_id,is_published,store_name');
    }

    public function findForCustomer(int $bookingId, int $customerId): ?Booking
    {
        return Booking::query()->forCustomer($customerId)->with(self::WITH)->find($bookingId);
    }

    public function findForSeller(int $bookingId, int $sellerId): ?Booking
    {
        return Booking::query()->forSeller($sellerId)->with([...self::WITH, 'customer'])->find($bookingId);
    }

    public function customerQuery(int $customerId, string $tab = 'all', string $sort = 'newest'): Builder
    {
        $query = Booking::query()->forCustomer($customerId)->with(['seller', 'service']);

        $this->applyCustomerTab($query, $tab);

        return $sort === 'oldest'
            ? $query->orderBy('starts_at')->orderBy('id')
            : $query->orderByDesc('starts_at')->orderByDesc('id');
    }

    public function customerCounts(int $customerId): array
    {
        $counts = [];

        foreach (['all', 'upcoming', 'completed', 'cancelled'] as $tab) {
            $query = Booking::query()->forCustomer($customerId);
            $this->applyCustomerTab($query, $tab);
            $counts[$tab] = $query->count();
        }

        return $counts;
    }

    public function sellerQuery(int $sellerId, string $tab = 'incoming'): Builder
    {
        // A booking awaiting online payment is not the provider's yet (requirement 7.1).
        $query = Booking::query()->forSeller($sellerId)->with(['customer', 'service'])
            ->where('status', '!=', BookingStatus::PendingPayment->value);

        match ($tab) {
            // Proposals waiting on the customer stay in Incoming until answered.
            'incoming' => $query->inStatuses([BookingStatus::AwaitingProvider, BookingStatus::AwaitingCustomer]),
            'upcoming' => $query->inStatuses([BookingStatus::Confirmed]),
            'active' => $query->inStatuses([BookingStatus::InProgress]),
            'completed' => $query->inStatuses([BookingStatus::Completed]),
            'closed' => $query->inStatuses(BookingStatus::stopped()),
            default => null,
        };

        return in_array($tab, ['completed', 'closed', 'all'], true)
            ? $query->orderByDesc('starts_at')->orderByDesc('id')
            : $query->orderBy('starts_at')->orderBy('id');
    }

    public function sellerCounts(int $sellerId): array
    {
        $byStatus = Booking::query()->forSeller($sellerId)
            ->where('status', '!=', BookingStatus::PendingPayment->value)
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $count = fn (BookingStatus ...$statuses): int => (int) collect($statuses)
            ->sum(fn (BookingStatus $s): int => (int) ($byStatus[$s->value] ?? 0));

        return [
            'incoming' => $count(BookingStatus::AwaitingProvider, BookingStatus::AwaitingCustomer),
            'upcoming' => $count(BookingStatus::Confirmed),
            'active' => $count(BookingStatus::InProgress),
            'completed' => $count(BookingStatus::Completed),
            'closed' => $count(...BookingStatus::stopped()),
            'all' => (int) $byStatus->sum(),
        ];
    }

    public function slotLoad(int $sellerId, CarbonImmutable $from, CarbonImmutable $to, ?int $ignoreBookingId = null): Collection
    {
        return Booking::query()
            ->forSeller($sellerId)
            ->inStatuses(BookingStatus::upcoming())
            ->where('starts_at', '<', $to)
            ->where('ends_at', '>', $from)
            ->when($ignoreBookingId !== null, fn (Builder $q) => $q->whereKeyNot($ignoreBookingId))
            ->get(['id', 'starts_at', 'ends_at']);
    }

    public function referenceExists(string $reference): bool
    {
        return Booking::query()->where('reference', $reference)->exists();
    }

    public function approvedRescheduleCount(int $bookingId): int
    {
        return BookingEvent::query()
            ->where('booking_id', $bookingId)
            ->where('kind', BookingEventKind::RescheduleApproved->value)
            ->count();
    }

    private function applyCustomerTab(Builder $query, string $tab): void
    {
        match ($tab) {
            'upcoming' => $query->inStatuses(BookingStatus::upcoming()),
            'completed' => $query->inStatuses([BookingStatus::Completed]),
            'cancelled' => $query->inStatuses(BookingStatus::stopped()),
            default => null,
        };
    }
}
