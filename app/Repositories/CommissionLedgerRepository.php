<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\BusinessType;
use App\Enums\CommissionStage;
use App\Models\Booking;
use App\Models\CommissionEntry;
use App\Models\Order;
use App\Repositories\Contracts\CommissionLedgerRepositoryContract;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Every select list below is a fixed string; the dates and the stage are bound
 * values. Refunded products of a delivered order are left out (NetOfRefunds).
 */
final class CommissionLedgerRepository implements CommissionLedgerRepositoryContract
{
    private const NOTHING = 'NULL as commission_paise, NULL as seller_payout_paise';

    public function entries(
        CommissionStage $stage,
        ?DateTimeInterface $from = null,
        ?DateTimeInterface $to = null,
        ?string $businessType = null,
    ): Builder {
        $earned = $stage === CommissionStage::Earned;
        $void = $stage === CommissionStage::NotEarned;

        // Even and odd ids: an order and a booking may share a number, a list row may not.
        $orders = $this->staged(Order::query(), $stage, 'placed_at', $from, $to, $businessType)
            ->selectRaw("id * 2 as id, 'Order' as kind, order_number as reference, seller_id, ? as stage", [$stage->value])
            ->selectRaw($earned ? 'delivered_at as dated_at' : 'placed_at as dated_at')
            ->selectRaw('ROUND('.NetOfRefunds::GRAND_TOTAL.' * 100) as grand_total_paise')
            ->selectRaw($void ? self::NOTHING : 'ROUND('.NetOfRefunds::COMMISSION_TOTAL.' * 100) as commission_paise, ROUND('.NetOfRefunds::SELLER_PAYOUT.' * 100) as seller_payout_paise');

        $bookings = $this->staged(Booking::query(), $stage, 'created_at', $from, $to, $businessType)
            ->selectRaw("id * 2 + 1 as id, 'Booking' as kind, reference, seller_id, ? as stage", [$stage->value])
            ->selectRaw($earned ? 'completed_at as dated_at' : 'created_at as dated_at')
            ->selectRaw('ROUND(total * 100) as grand_total_paise')
            ->selectRaw($void ? self::NOTHING : 'ROUND(commission * 100) as commission_paise, ROUND(seller_payout * 100) as seller_payout_paise');

        return CommissionEntry::query()->fromSub($orders->toBase()->unionAll($bookings->toBase()), 'commission_entries');
    }

    public function earnedPerStore(?DateTimeInterface $from = null, ?DateTimeInterface $to = null): QueryBuilder
    {
        $orders = Order::query()->earned($from, $to)->toBase()
            ->selectRaw('seller_id, 1 as delivered, 0 as booked, '.NetOfRefunds::GRAND_TOTAL.' as gmv, '.NetOfRefunds::COMMISSION_TOTAL.' as commission, '.NetOfRefunds::SELLER_PAYOUT.' as payout');
        $bookings = Booking::query()->earned($from, $to)->toBase()
            ->selectRaw('seller_id, 0 as delivered, 1 as booked, total as gmv, commission, seller_payout as payout');

        return DB::query()->fromSub($orders->unionAll($bookings), 'earned_rows')
            ->groupBy('seller_id')
            ->selectRaw('seller_id as earned_seller_id, SUM(delivered) as delivered_count, SUM(booked) as booked_count')
            ->selectRaw('SUM(gmv) as gmv_rupees, SUM(commission) as commission_rupees, SUM(payout) as payout_rupees');
    }

    public function earnedPerCategory(?DateTimeInterface $from = null, ?DateTimeInterface $to = null): QueryBuilder
    {
        // An item's category is a subcategory; its parent is the marketplace category.
        $orders = Order::query()->earned($from, $to)
            ->join('order_lines', 'order_lines.order_id', '=', 'orders.id')
            ->join('items', 'items.id', '=', 'order_lines.item_id')
            ->join('categories as sub', 'sub.id', '=', 'items.category_id')
            ->toBase()
            ->selectRaw('COALESCE(sub.parent_id, sub.id) as root_id, orders.id as order_id, NULL as booking_id')
            ->selectRaw(NetOfRefunds::LINE_UNITS.' as units, '.NetOfRefunds::LINE_PAID.' as sales, '.NetOfRefunds::LINE_COMMISSION.' as commission');
        // A booking with several services is counted per service below, each in its own category.
        $bookings = Booking::query()->earned($from, $to)->whereDoesntHave('services')
            ->join('items', 'items.id', '=', 'bookings.service_item_id')
            ->join('categories as sub', 'sub.id', '=', 'items.category_id')
            ->toBase()
            ->selectRaw('COALESCE(sub.parent_id, sub.id) as root_id, NULL as order_id, bookings.id as booking_id')
            ->selectRaw('0 as units, bookings.price - bookings.discount as sales, bookings.commission as commission');
        $together = Booking::query()->earned($from, $to)
            ->join('booking_services', 'booking_services.booking_id', '=', 'bookings.id')
            ->join('items', 'items.id', '=', 'booking_services.service_item_id')
            ->join('categories as sub', 'sub.id', '=', 'items.category_id')
            ->toBase()
            ->selectRaw('COALESCE(sub.parent_id, sub.id) as root_id, NULL as order_id, bookings.id as booking_id')
            ->selectRaw('0 as units, booking_services.price - booking_services.discount as sales, booking_services.commission as commission');

        return DB::query()->fromSub($orders->unionAll($bookings)->unionAll($together), 'earned_rows')
            ->groupBy('root_id')
            ->selectRaw('root_id, COUNT(DISTINCT order_id) as orders_count, COUNT(DISTINCT booking_id) as bookings_count')
            ->selectRaw('SUM(units) as units, SUM(sales) as sales, SUM(commission) as commission');
    }

    /** A stage and its window: what is earned by its own date, the rest by the day it was placed. */
    private function staged(
        Builder $query,
        CommissionStage $stage,
        string $placedAt,
        ?DateTimeInterface $from,
        ?DateTimeInterface $to,
        ?string $businessType,
    ): Builder {
        $type = BusinessType::tryFrom((string) $businessType);

        $stage === CommissionStage::Earned
            ? $query->earned($from, $to)
            : $query->inCommissionStage($stage)
                ->when($from !== null, fn (Builder $q) => $q->where($placedAt, '>=', $from))
                ->when($to !== null, fn (Builder $q) => $q->where($placedAt, '<=', $to));

        return $query->when($type !== null, fn (Builder $q) => $q->whereHas('seller', fn (Builder $s) => $s->ofBusinessType($type)));
    }
}
