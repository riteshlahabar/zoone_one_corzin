<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Repositories\Contracts\PaymentRepositoryContract;
use App\StateMachine\TransitionTable;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class PaymentRepository implements PaymentRepositoryContract
{
    public function findByGatewayOrderId(string $gatewayOrderId): ?Payment
    {
        $gatewayOrderId = trim($gatewayOrderId);

        if ($gatewayOrderId === '') {
            return null;
        }

        return Payment::query()
            ->with('order')
            ->where('gateway_order_id', $gatewayOrderId)
            ->first();
    }

    public function latestForOrder(int $orderId): ?Payment
    {
        return Payment::query()
            ->with('order')
            ->forOrder($orderId)
            ->latest('id')
            ->first();
    }

    public function decisiveForBooking(int $bookingId): ?Payment
    {
        $attempts = Payment::query()->where('booking_id', $bookingId)->latest('id')->get();

        return $attempts->firstWhere('status', PaymentStatus::Paid)
            ?? $attempts->firstWhere('status', PaymentStatus::Refunded)
            ?? $attempts->first();
    }

    public function onlineAttemptsFor(array $orderIds, ?int $bookingId, ?int $tableBookingId): Collection
    {
        return Payment::query()->whereNotNull('gateway_order_id')
            ->where(fn (Builder $any) => $any
                ->whereIn('order_id', $orderIds)
                ->when($bookingId !== null, fn (Builder $q) => $q->orWhere('booking_id', $bookingId))
                ->when($tableBookingId !== null, fn (Builder $q) => $q->orWhere('table_booking_id', $tableBookingId)))
            ->get()->toBase();
    }

    public function heldOnStoppedOrders(): array
    {
        $held = [];

        foreach (OrderStatus::cases() as $status) {
            // Marked refunded before its payment arrived: the order is done, the money may not be.
            $marked = $status === OrderStatus::Refunded;

            if (! $marked && ! TransitionTable::allowsActor($status, OrderStatus::Refunded, OrderActor::Admin)) {
                continue;
            }

            // Order::capturedPayment()'s rule: cash is not sent back through a gateway.
            $payments = Payment::query()
                ->captured()
                ->where('gateway', '!=', Payment::COD)
                ->whereHas('order', fn (Builder $order) => $order->where('status', $status->value));

            $count = (clone $payments)->distinct()->count('order_id');

            if ($marked && $count === 0) {
                continue;
            }

            $held[] = [
                'status' => $status,
                'count' => $count,
                'amount' => Money::fromDecimal($payments->sum('amount') ?? 0),
            ];
        }

        return $held;
    }
}
