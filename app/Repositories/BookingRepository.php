<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Booking\StoredTime;
use App\Enums\BookingEventKind;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingEvent;
use App\Models\PayoutLine;
use App\Repositories\Contracts\BookingRepositoryContract;
use App\Support\EarningsTotals;
use App\Support\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class BookingRepository implements BookingRepositoryContract
{
    private const WITH = ['seller', 'service.category', 'package', 'events', 'review', 'services'];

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
        return Booking::query()
            ->withShown(
                ['shown_commission' => 'commission', 'shown_payout' => 'seller_payout'],
                // No commission is known until the customer accepts a quoted price.
                Booking::query()->awaitingPrice()->select('bookings.id'),
            )
            ->with(['seller:id,seller_account_id,is_published,store_name', 'service:id,kind,price_type']);
    }

    public function unsettledCompletedQuery(int $sellerId, \DateTimeInterface $from, \DateTimeInterface $to): Builder
    {
        return Booking::query()
            ->forSeller($sellerId)
            ->earned($from, $to)
            ->creditedToWallet()
            ->whereNotIn('id', PayoutLine::query()->whereNotNull('booking_id')->select('booking_id'))
            ->orderBy('completed_at')
            ->orderBy('id');
    }

    public function findForCustomer(int $bookingId, int $customerId): ?Booking
    {
        return Booking::query()->forCustomer($customerId)->with(self::WITH)->find($bookingId);
    }

    public function findByReferenceForCustomer(string $reference, int $customerId): ?Booking
    {
        return Booking::query()->forCustomer($customerId)->where('reference', $reference)->first();
    }

    public function findForSeller(int $bookingId, int $sellerId): ?Booking
    {
        return Booking::query()->forSeller($sellerId)->with([...self::WITH, 'customer'])->find($bookingId);
    }

    public function customerQuery(int $customerId, string $tab = 'all', string $sort = 'newest'): Builder
    {
        $query = Booking::query()->forCustomer($customerId)->with(['seller', 'service', 'review', 'reviews']);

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

    public function recentForSeller(int $sellerId, int $limit = 5): Collection
    {
        // events: the status label names the provider when it cancelled.
        return Booking::query()->forSeller($sellerId)->with(['customer:id,name', 'service', 'events'])
            ->where('status', '!=', BookingStatus::PendingPayment->value)
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function appointmentCountForSeller(int $sellerId, \DateTimeInterface $from, \DateTimeInterface $to): int
    {
        return Booking::query()->forSeller($sellerId)
            ->whereBetween('starts_at', [$from, $to])
            ->inStatuses([
                BookingStatus::AwaitingProvider, BookingStatus::AwaitingCustomer,
                BookingStatus::Confirmed, BookingStatus::InProgress, BookingStatus::Completed,
            ])
            ->count();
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

    public function liveBetween(int $sellerId, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return Booking::query()
            ->forSeller($sellerId)
            ->inStatuses(BookingStatus::upcoming())
            ->where('starts_at', '<', $to)
            ->where('ends_at', '>', $from)
            ->with('customer:id,name')
            ->orderBy('starts_at')
            ->orderBy('id')
            ->get(['id', 'reference', 'customer_id', 'status', 'starts_at', 'ends_at']);
    }

    public function liveStarts(int $sellerId): Collection
    {
        // From the start of today, so a job under way still counts.
        $since = StoredTime::of(IstDate::today());
        $columns = ['starts_at', 'reschedule_starts_at', 'proposed_starts_at'];

        return Booking::query()
            ->forSeller($sellerId)
            ->inStatuses(BookingStatus::upcoming())
            ->where(fn (Builder $q) => $q->where('starts_at', '>=', $since)
                ->orWhere('reschedule_starts_at', '>=', $since)
                ->orWhere('proposed_starts_at', '>=', $since))
            ->get(['id', ...$columns])
            ->toBase()
            ->flatMap(fn (Booking $booking): array => array_map(fn (string $column) => $booking->{$column}, $columns))
            ->filter(fn (mixed $at): bool => $at !== null && $at >= $since)
            ->map(fn (mixed $at): CarbonImmutable => CarbonImmutable::instance($at))
            ->values();
    }

    public function referenceExists(string $reference): bool
    {
        return Booking::query()->where('reference', $reference)->exists();
    }

    public function agreedQuery(): Builder
    {
        return Booking::query()
            ->inStatuses([BookingStatus::Confirmed, BookingStatus::InProgress, BookingStatus::Completed])
            ->with(['seller.account', 'service.gstRate', 'service.category.parent', 'services.service.gstRate', 'services.service.category.parent']);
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
