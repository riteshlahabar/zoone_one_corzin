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

    public function heldOnStoppedOrders(): array
    {
        $held = [];

        foreach (OrderStatus::cases() as $status) {
            if (! TransitionTable::allowsActor($status, OrderStatus::Refunded, OrderActor::Admin)) {
                continue;
            }

            // Order::capturedPayment()'s rule: cash is not sent back through a gateway.
            $payments = Payment::query()
                ->captured()
                ->where('gateway', '!=', Payment::COD)
                ->whereHas('order', fn (Builder $order) => $order->where('status', $status->value));

            $held[] = [
                'status' => $status,
                'count' => (clone $payments)->distinct()->count('order_id'),
                'amount' => Money::fromDecimal($payments->sum('amount') ?? 0),
            ];
        }

        return $held;
    }
}
