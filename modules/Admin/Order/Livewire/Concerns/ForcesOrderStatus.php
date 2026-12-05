<?php

declare(strict_types=1);

namespace Modules\Admin\Order\Livewire\Concerns;

use App\Actions\Order\ForceOrderStatusAction;
use App\Enums\OrderStatus;
use App\Exceptions\OrderTransitionDeniedException;
use App\Models\Order;

/**
 * The override — the one path in the application that ignores TransitionTable.
 *
 * Three guards stand between a click and a forced status, and all three are
 * needed because this is the move that can make an order payout-eligible:
 *
 *  1. EnsureAdmin on the route — nobody else reaches the screen.
 *  2. ForceOrderStatusAction re-checks UserRole::Admin, so the power does not
 *     depend on the middleware being remembered. It is the floor.
 *  3. A reason is mandatory, enforced by OrderStateMachine::force() as well as
 *     here, so there is no silent force to find in the audit columns later.
 *
 * This closes the gap docs/security-phase-1.md recorded against force(): the
 * action was written to authorise, and this is the screen that calls it.
 *
 * Expects the host component to provide orderOrFail() and closePanel().
 */
trait ForcesOrderStatus
{
    public string $forceTarget = '';

    public string $forceReason = '';

    /**
     * Every status except the one the order is already in — force() refuses a
     * no-op, so offering the current status would be offering an error.
     *
     * @return array<string, string>
     */
    private function forceOptions(Order $order): array
    {
        $options = OrderStatus::options();

        unset($options[$order->status->value]);

        return $options;
    }

    public function forceStatus(): void
    {
        $order = $this->orderOrFail();

        $this->validatePanel(
            [
                'forceTarget' => ['required', 'string'],
                'forceReason' => ['required', 'string', 'min:10', 'max:1000'],
            ],
            [
                'forceTarget.required' => 'Choose the status to force this order to.',
                'forceReason.required' => 'A forced status needs a reason. It is written to the order.',
                'forceReason.min' => 'Give at least 10 characters — this is the only record of why.',
                'forceReason.max' => 'Keep the reason under 1000 characters.',
            ],
            ['forceTarget', 'forceReason'],
        );

        $target = OrderStatus::tryFrom($this->forceTarget);

        // Not a status at all, or the one it already holds: refused on the
        // field rather than thrown, because it is the operator's own input.
        if ($target === null || $target === $order->status) {
            $this->addError('forceTarget', 'Choose a status the order is not already in.');
            $this->dispatch('crud-focus-invalid', field: 'forceTarget');

            return;
        }

        try {
            $forced = app(ForceOrderStatusAction::class)->handle(
                order: $order,
                target: $target,
                by: auth()->user(),
                reason: $this->forceReason,
            );

            session()->flash(
                'success',
                "Order {$forced->order_number} was forced to {$target->label()}. The reason is on the order.",
            );
        } catch (OrderTransitionDeniedException $e) {
            session()->flash('error', $e->getMessage());
        }

        $this->forceTarget = '';
        $this->forceReason = '';
        $this->closePanel();
    }
}
