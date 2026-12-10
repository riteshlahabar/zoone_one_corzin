<?php

declare(strict_types=1);

namespace App\Actions\Order;

use App\Actions\Order\Concerns\ChangesOrderStatus;
use App\Actions\Wallet\RecordOrderDeliveryAction;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\StateMachine\OrderStateMachine;
use Illuminate\Support\Facades\DB;

/**
 * The customer has the goods. Terminal, and the only status a payout run may
 * count — it stamps delivered_at, which is the settlement window's date.
 *
 * It also posts the order to the store's wallet ledger, in the same
 * transaction, so a delivered order and its ledger entry cannot drift apart.
 */
final class DeliverOrderAction
{
    use ChangesOrderStatus;

    public function __construct(
        private readonly OrderStateMachine $machine,
        private readonly RecordOrderDeliveryAction $ledger,
    ) {}

    public function handle(Order $order, User $by): Order
    {
        return DB::transaction(function () use ($order, $by): Order {
            $delivered = $this->applyStatus(
                order: $order,
                target: OrderStatus::Delivered,
                actor: OrderActor::Seller,
                by: $by,
            );

            $this->ledger->handle($delivered);

            return $delivered;
        });
    }
}
