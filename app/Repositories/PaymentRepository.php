<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Repositories\Contracts\PaymentRepositoryContract;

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
}
