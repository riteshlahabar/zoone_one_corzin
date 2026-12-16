<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\BookingStatus;
use App\Enums\BusinessType;
use App\Enums\ItemKind;
use App\Enums\OrderStatus;
use App\Enums\PayoutStatus;
use App\Enums\RefundRequestStatus;
use App\Enums\SellerStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\Payout;
use App\Models\RefundRequest;
use App\Models\Seller;
use App\Models\SellerAccount;
use App\Models\SellerSubscription;
use App\Repositories\Contracts\DashboardRepositoryContract;
use App\Support\Money;
use DateTimeInterface;
use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Point 60: every figure is a query, nothing is cached or typed in.
 *
 * Gross sales are what customers paid for delivered orders and completed
 * bookings; commission is what those same orders and bookings were charged, and
 * platform revenue is only commission plus subscription fees, never the whole
 * order amount. A refunded or cancelled order or booking is in none of them,
 * nor is a refunded product of a delivered order (NetOfRefunds): "earned" is
 * App\Models\Concerns\EarnsCommission's rule.
 *
 * "Active" stores and listings are what a customer can open right now
 * (Seller::trading(), Item::sellable()), so a suspended vendor has none.
 *
 * A "store" is a seller row and a "vendor" is the seller account behind it,
 * counted by the account's own status: a newly registered vendor has no store
 * yet, and one account may run several.
 */
final class DashboardRepository implements DashboardRepositoryContract
{
    public function vendorStats(): array
    {
        $accounts = SellerAccount::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return [
            'vendors' => (int) $accounts->sum(),
            'activeVendors' => (int) ($accounts[SellerStatus::Approved->value] ?? 0),
            'pendingVendors' => (int) ($accounts[SellerStatus::Pending->value] ?? 0),
            'suspendedVendors' => (int) ($accounts[SellerStatus::Suspended->value] ?? 0),
            'stores' => (int) Seller::query()->count(),
            'activeStores' => (int) Seller::query()->trading()->count(),
        ];
    }

    public function newestPendingVendors(int $limit): Collection
    {
        return SellerAccount::query()
            ->awaitingApproval()
            ->with('owner:id,name,email,phone')
            ->withCount(['documents', 'documents as unverified_documents_count' => fn (Builder $q) => $q->whereNull('verified_at')])
            ->latest('created_at')
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function catalogueStats(): array
    {
        $listings = fn (): Builder => Item::query()->standalone();
        $ofType = fn (BusinessType $type): Builder => $listings()
            ->where('kind', $type->itemKind()->value)
            ->whereHas('category', fn (Builder $c) => $c->ofBusinessType($type));
        $active = (int) $listings()->sellable()->whereHas('seller', fn (Builder $s) => $s->trading())->count();

        return [
            'products' => (int) $ofType(BusinessType::Product)->count(),
            'food' => (int) $ofType(BusinessType::Food)->count(),
            'services' => (int) $listings()->where('kind', ItemKind::Service->value)->count(),
            'active' => $active,
            'inactive' => (int) $listings()->count() - $active,
        ];
    }

    public function orderStats(DateTimeInterface $from, DateTimeInterface $to): array
    {
        $orders = fn (): Builder => Order::query()->whereBetween('created_at', [$from, $to]);
        $bookings = fn (): Builder => Booking::query()->whereBetween('created_at', [$from, $to]);
        $food = Category::query()->select('id')->whereNull('parent_id')->where('business_type', BusinessType::Food->value);
        $foodSellers = Seller::query()->select('id')->whereIn('category_id', $food);

        $pending = [OrderStatus::PendingPayment, OrderStatus::Placed, OrderStatus::Accepted, OrderStatus::Preparing, OrderStatus::Ready, OrderStatus::Dispatched];
        $values = fn (array $cases): array => array_map(fn ($case) => $case->value, $cases);

        return [
            'productOrders' => (int) $orders()->whereNotIn('seller_id', $foodSellers)->count(),
            'foodOrders' => (int) $orders()->whereIn('seller_id', $foodSellers)->count(),
            'bookings' => (int) $bookings()->count(),
            'pending' => (int) $orders()->whereIn('status', $values($pending))->count()
                + (int) $bookings()->whereIn('status', $values([BookingStatus::AwaitingProvider, BookingStatus::AwaitingCustomer, BookingStatus::Confirmed, BookingStatus::InProgress]))->count(),
            'completed' => (int) $orders()->where('status', OrderStatus::Delivered->value)->count()
                + (int) $bookings()->where('status', BookingStatus::Completed->value)->count(),
            'cancelled' => (int) $orders()->whereIn('status', $values([OrderStatus::Cancelled, OrderStatus::Rejected, OrderStatus::Refunded]))->count()
                + (int) $bookings()->whereIn('status', $values([BookingStatus::Cancelled, BookingStatus::Declined]))->count(),
        ];
    }

    public function subscriptionStats(DateTimeInterface $from, DateTimeInterface $to): array
    {
        $now = now();
        $sold = SellerSubscription::query()->where('status', SubscriptionStatus::Active->value)->whereBetween('decided_at', [$from, $to]);

        return [
            'active' => (int) SellerSubscription::query()->runningAt($now)->count(),
            'expired' => (int) SellerSubscription::query()->endedBy($now)->count(),
            'expiringSoon' => (int) SellerSubscription::query()->endingWithinDays($now, 7)->count(),
            'revenue' => $this->sum($sold, 'price'),
        ];
    }

    public function financeStats(DateTimeInterface $from, DateTimeInterface $to): array
    {
        $delivered = Order::query()->earned($from, $to);
        $bookings = Booking::query()->earned($from, $to);
        $commission = $this->sum(clone $delivered, NetOfRefunds::column(NetOfRefunds::COMMISSION_TOTAL))->add($this->sum(clone $bookings, 'commission'));
        $subscriptions = $this->subscriptionStats($from, $to)['revenue'];

        return [
            'gross' => $this->sum(clone $delivered, NetOfRefunds::column(NetOfRefunds::GRAND_TOTAL))->add($this->sum(clone $bookings, 'total')),
            'commission' => $commission,
            'subscriptions' => $subscriptions,
            'platform' => $commission->add($subscriptions),
            'pendingSettlement' => $this->sum(Payout::query()->where('status', PayoutStatus::Pending->value), 'net'),
            'settled' => $this->sum(Payout::query()->where('status', PayoutStatus::Paid->value)->whereBetween('paid_at', [$from, $to]), 'net'),
            'refunds' => $this->sum(RefundRequest::query()
                ->whereIn('status', [RefundRequestStatus::Approved->value, RefundRequestStatus::Resolved->value])
                ->whereBetween('decided_at', [$from, $to]), 'approved_amount'),
        ];
    }

    /** A DECIMAL(12,2) column summed in SQL and read back exactly as Money. */
    private function sum(Builder $query, string|Expression $column): Money
    {
        return Money::fromDecimal((string) ($query->sum($column) ?? '0'));
    }
}
