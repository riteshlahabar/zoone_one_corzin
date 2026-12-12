<?php

declare(strict_types=1);

namespace App\Actions\Order;

use App\Actions\Coupon\ReleaseCouponRedemptionAction;
use App\Actions\Order\Concerns\ChangesOrderStatus;
use App\Actions\Payment\RefundIfPaidOnlineAction;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Cancellation by the customer, by an admin, or by the payment expiry job.
 *
 * Which of those three may cancel from which status is TransitionTable's
 * decision, not this action's — a seller cancelling is refused there, and an
 * order already dispatched is refused for everyone.
 */
final class CancelOrderAction
{
    use ChangesOrderStatus;

    public function handle(
        Order $order,
        OrderActor $actor,
        string $reason,
        ?User $by = null,
    ): Order {
        $reason = $this->requireReason($reason, 'A cancellation needs a reason.');

        // Cancellation is refused once dispatched, so the goods are still in
        // the shop and the stock goes back with the move.
        $cancelled = DB::transaction(function () use ($order, $actor, $reason, $by): Order {
            $cancelled = $this->applyStatus(
                order: $order,
                target: OrderStatus::Cancelled,
                actor: $actor,
                by: $by,
                reason: $reason,
            );

            app(RestoreOrderStockAction::class)->handle($cancelled);
            app(ReleaseCouponRedemptionAction::class)->handle($cancelled);

            return $cancelled;
        });

        app(RefundIfPaidOnlineAction::class)->handle($cancelled, 'Order cancelled: '.$reason);

        return $cancelled->refresh();
    }
}
