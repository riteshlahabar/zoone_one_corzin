<?php

declare(strict_types=1);

namespace App\Actions\Payment;

use App\Enums\OrderActor;
use App\Models\Order;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Requirement 7.7: a store order cancelled or rejected after it was paid
 * online is refunded at once — only that store's amount, so the other stores'
 * orders of the same checkout are untouched. COD orders have nothing to give
 * back. A gateway refusal is logged and left for admin's Refund action.
 */
final class RefundIfPaidOnlineAction
{
    public function handle(Order $order, string $reason): void
    {
        $payment = $order->capturedPayment()->first();

        if ($payment === null || ! $payment->isOnline()) {
            return;
        }

        try {
            app(RefundPaymentAction::class)->handle($payment, OrderActor::System, null, $reason);
        } catch (Throwable $e) {
            Log::error('Automatic refund failed; refund from the admin order screen.', ['order' => $order->id, 'error' => $e->getMessage()]);
        }
    }
}
