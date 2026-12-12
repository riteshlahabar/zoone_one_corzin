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
 * The seller refuses the order. Terminal except for the refund, which the
 * payment side moves on from here — see OrderStateMachine::owesRefund().
 */
final class RejectOrderAction
{
    use ChangesOrderStatus;

    public function handle(Order $order, User $by, string $reason): Order
    {
        $reason = $this->requireReason($reason, 'Tell the customer why the order was rejected.');

        // The goods never left the shop, so the stock goes back with the move.
        $rejected = DB::transaction(function () use ($order, $by, $reason): Order {
            $rejected = $this->applyStatus(
                order: $order,
                target: OrderStatus::Rejected,
                actor: OrderActor::Seller,
                by: $by,
                reason: $reason,
            );

            app(RestoreOrderStockAction::class)->handle($rejected);
            app(ReleaseCouponRedemptionAction::class)->handle($rejected);

            return $rejected;
        });

        app(RefundIfPaidOnlineAction::class)->handle($rejected, 'Order rejected: '.$reason);

        return $rejected->refresh();
    }
}
