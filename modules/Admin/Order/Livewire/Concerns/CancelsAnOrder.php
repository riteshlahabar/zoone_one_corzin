<?php

declare(strict_types=1);

namespace Modules\Admin\Order\Livewire\Concerns;

use App\Actions\Order\CancelOrderAction;
use App\Enums\OrderActor;
use App\Enums\OrderStatus;
use App\Exceptions\OrderTransitionDeniedException;
use App\Models\Order;
use App\StateMachine\OrderStateMachine;

/**
 * Admin's one *legal* move on an order: cancelling it on the customer's behalf,
 * which is the support-desk job the seller panel cannot do.
 *
 * It goes through TransitionTable like any other move, so the window it is
 * offered in is the table's decision — placed through ready, closing at
 * dispatched because the goods have left the store. Forcing a cancel outside
 * that window is a different power with a different trait.
 *
 * Expects the host component to provide orderOrFail() and closePanel().
 */
trait CancelsAnOrder
{
    public string $cancelReason = '';

    /** Whether to draw the cancel button at all. The machine decides, not the screen. */
    private function mayCancel(Order $order): bool
    {
        return app(OrderStateMachine::class)->allows(
            $order->status,
            OrderStatus::Cancelled,
            OrderActor::Admin,
        );
    }

    public function cancelOrder(): void
    {
        $order = $this->orderOrFail();

        // Re-asked after the screen was drawn: someone may have moved the
        // order in the meantime, and a stale button must not cancel a
        // dispatched order.
        if (! $this->mayCancel($order)) {
            session()->flash('error', 'This order can no longer be cancelled. Force a status instead.');
            $this->closePanel();

            return;
        }

        $this->validatePanel(
            ['cancelReason' => ['required', 'string', 'min:10', 'max:1000']],
            [
                'cancelReason.required' => 'Enter why the order is being cancelled. The customer is shown exactly this.',
                'cancelReason.min' => 'Give at least 10 characters — the customer and the seller both read this.',
                'cancelReason.max' => 'Keep the reason under 1000 characters.',
            ],
            ['cancelReason'],
        );

        try {
            $cancelled = app(CancelOrderAction::class)->handle(
                order: $order,
                actor: OrderActor::Admin,
                reason: $this->cancelReason,
                by: auth()->user(),
            );

            session()->flash(
                'success',
                "Order {$cancelled->order_number} is cancelled. Refund the payment next if money was taken.",
            );
        } catch (OrderTransitionDeniedException $e) {
            session()->flash('error', $e->getMessage());
        }

        $this->cancelReason = '';
        $this->closePanel();
    }
}
